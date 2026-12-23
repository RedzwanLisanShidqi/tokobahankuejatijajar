<?php

namespace App\Services;

use App\Models\CashClosing;
use App\Models\CashClosingDetail;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CashClosingService
{
    /**
     * Menghitung total penjualan hari ini per metode pembayaran dari transaksi selesai.
     */
    public function getTodaySystemTotals(string $date): array
    {
        $totals = Transaction::whereDate('transacted_at', $date)
            ->where('status', 'selesai')
            ->select('payment_method', DB::raw('COALESCE(SUM(total), 0) as total_amount'))
            ->groupBy('payment_method')
            ->pluck('total_amount', 'payment_method');

        return [
            'tunai'    => (int) round((float) ($totals['tunai'] ?? 0)),
            'qris'     => (int) round((float) ($totals['qris'] ?? 0)),
            'transfer' => (int) round((float) ($totals['transfer'] ?? 0)),
        ];
    }

    /**
     * Menyimpan laporan tutup kas harian (maksimal 1 laporan per pengguna per hari).
     */
    public function store(array $data, int $userId): CashClosing
    {
        $today = now()->toDateString();

        return DB::transaction(function () use ($data, $userId, $today) {
            $alreadyExists = CashClosing::whereDate('closing_date', $today)
                ->where('created_by', $userId)
                ->lockForUpdate()
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'closing' => 'Anda sudah menyimpan laporan tutup kas untuk hari ini.',
                ]);
            }

            $systemTotals = $this->getTodaySystemTotals($today);
            $creator = User::find($userId);
            $isPemilik = $creator && $creator->isPemilik();

            $closing = CashClosing::create([
                'closing_date' => $today,
                'created_by'   => $userId,
                'notes'        => $data['notes'] ?? null,
                'status'       => $isPemilik ? 'sudah_diperiksa' : 'belum_diperiksa',
                'reviewed_by'  => $isPemilik ? $userId : null,
                'reviewed_at'  => $isPemilik ? now() : null,
            ]);

            foreach (['tunai', 'qris', 'transfer'] as $method) {
                $systemAmount = $systemTotals[$method];
                $actualAmount = (int) round((float) ($data['actual'][$method] ?? 0));
                $difference   = $actualAmount - $systemAmount;

                CashClosingDetail::create([
                    'cash_closing_id' => $closing->id,
                    'payment_method'  => $method,
                    'system_amount'   => $systemAmount,
                    'actual_amount'   => $actualAmount,
                    'difference'      => $difference,
                ]);
            }

            return $closing;
        });
    }

    /**
     * Pemilik menandai laporan tutup kas sudah diperiksa.
     */
    public function markAsReviewed(CashClosing $cashClosing, int $reviewerId): void
    {
        if ($cashClosing->status === 'sudah_diperiksa') {
            return;
        }

        $cashClosing->update([
            'status'      => 'sudah_diperiksa',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => now(),
        ]);
    }
}