<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportService
{
    public function parseFilters(Request $request): array
    {
        $periodMode = $request->input('period_mode', 'daily');
        $today = now()->toDateString();

        if ($periodMode === 'range') {
            $startDate = $request->input('start_date') ?: $today;
            $endDate   = $request->input('end_date') ?: $startDate;
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }
            $periodLabel = Carbon::parse($startDate)->format('d/m/Y') . ' s/d ' . Carbon::parse($endDate)->format('d/m/Y');
        } else {
            $date = $request->input('date') ?: $today;
            $startDate = $date;
            $endDate   = $date;
            $periodLabel = Carbon::parse($date)->translatedFormat('l, j F Y');
        }

        $paymentMethod = $request->input('payment_method');
        $userId        = $request->input('user_id');
        $tab           = $request->input('tab', 'penjualan');

        $filterParts = [];
        $filterParts[] = 'Metode: ' . ($paymentMethod ? strtoupper($paymentMethod) : 'Semua');
        if ($userId) {
            $cashierName = User::where('id', $userId)->value('name') ?? '-';
            $filterParts[] = 'Petugas: ' . $cashierName;
        } else {
            $filterParts[] = 'Petugas: Semua';
        }

        return [
            'period_mode'    => $periodMode,
            'date'           => $startDate,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'period_label'   => $periodLabel,
            'payment_method' => $paymentMethod,
            'user_id'        => $userId,
            'tab'            => $tab,
            'filter_label'   => implode(' | ', $filterParts),
        ];
    }

    public function getReportData(array $filters): array
    {
        $query = Transaction::with(['user:id,name', 'items'])
            ->where('status', 'selesai')
            ->whereDate('transacted_at', '>=', $filters['start_date'])
            ->whereDate('transacted_at', '<=', $filters['end_date']);

        if (!empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        $transactions = $query->orderByDesc('transacted_at')->orderByDesc('id')->get();

        $totalSales    = 0;
        $totalProfit   = 0;
        $totalTunai    = 0;
        $totalQris     = 0;
        $totalTransfer = 0;

        $rows = $transactions->map(function (Transaction $trx) use (
            &$totalSales, &$totalProfit, &$totalTunai, &$totalQris, &$totalTransfer
        ) {
            $trxTotal = (int) round((float) $trx->total);
            $totalSales += $trxTotal;

            if ($trx->payment_method === 'tunai') {
                $totalTunai += $trxTotal;
            } elseif ($trx->payment_method === 'qris') {
                $totalQris += $trxTotal;
            } elseif ($trx->payment_method === 'transfer') {
                $totalTransfer += $trxTotal;
            }

            $hasMissingCost = $trx->items->contains(fn($item) => $item->cost_price === null);
            $grossProfit = null;

            if (!$hasMissingCost) {
                $grossProfit = $trx->items->sum(function ($item) {
                    $sell = (int) round((float) $item->selling_price);
                    $cost = (int) round((float) $item->cost_price);
                    return ($sell - $cost) * (int) $item->quantity;
                });
                $totalProfit += $grossProfit;
            }

            return [
                'id'                 => $trx->id,
                'transaction_number' => $trx->transaction_number,
                'transacted_at'      => $trx->transacted_at,
                'cashier_name'       => $trx->user->name ?? '-',
                'payment_method'     => $trx->payment_method,
                'total'              => $trxTotal,
                'has_missing_cost'   => $hasMissingCost,
                'gross_profit'       => $grossProfit,
            ];
        });

        return [
            'rows'    => $rows,
            'summary' => [
                'total_sales'    => $totalSales,
                'gross_profit'   => $totalProfit,
                'total_tunai'    => $totalTunai,
                'total_qris'     => $totalQris,
                'total_transfer' => $totalTransfer,
            ],
        ];
    }
}
