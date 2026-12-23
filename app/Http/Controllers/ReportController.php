<?php

namespace App\Http\Controllers;

use App\Models\CashClosing;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ReportController extends Controller
{
    private function buildDailyReportData(Request $request, int $wordsPerLine = 10): array
    {
        $startDate = $request->filled('start_date') ? $request->start_date : null;
        $endDate   = $request->filled('end_date') ? $request->end_date : null;
        $search    = $request->filled('search') ? mb_strtolower(trim($request->search)) : null;
        $sort      = $request->input('sort', 'newest');

        // 1. Ambil seluruh transaksi selesai sesuai filter tanggal
        $trxQuery = Transaction::with(['items:id,transaction_id,quantity,cost_price,subtotal'])
            ->where('status', 'selesai');

        if ($startDate) {
            $trxQuery->whereDate('transacted_at', '>=', $startDate);
        }
        if ($endDate) {
            $trxQuery->whereDate('transacted_at', '<=', $endDate);
        }

        $transactions = $trxQuery->get();

        // 2. Ambil tutup kas yang berhak tampil di laporan:
        //    - Tutup kas Pemilik langsung masuk tanpa perlu konfirmasi
        //    - Tutup kas Pegawai hanya masuk jika sudah dikonfirmasi Pemilik (status = 'sudah_diperiksa')
        $closingQuery = CashClosing::with(['details', 'creator:id,role,name'])
            ->where(function ($q) {
                $q->where('status', 'sudah_diperiksa')
                  ->orWhereHas('creator', fn($u) => $u->where('role', 'pemilik'));
            });

        if ($startDate) {
            $closingQuery->whereDate('closing_date', '>=', $startDate);
        }
        if ($endDate) {
            $closingQuery->whereDate('closing_date', '<=', $endDate);
        }

        $closings = $closingQuery->get();

        // 3. Kumpulkan seluruh tanggal unik dari transaksi & tutup kas yang lolos filter
        $grouped = [];

        foreach ($transactions as $trx) {
            $dateKey = $trx->transacted_at->format('Y-m-d');
            if (!isset($grouped[$dateKey])) {
                $grouped[$dateKey] = [
                    'date'             => $dateKey,
                    'tunai'            => 0,
                    'qris'             => 0,
                    'transfer'         => 0,
                    'total'            => 0,
                    'total_modal'      => 0,
                    'keuntungan_kotor' => 0,
                    'has_selisih'      => false,
                    'selisih_tunai'    => 0,
                    'selisih_qris'     => 0,
                    'selisih_transfer' => 0,
                    'selisih'          => 0,
                    'notes'            => [],
                ];
            }

            $trxTotal = (int) round((float) $trx->total);
            $grouped[$dateKey]['total'] += $trxTotal;

            if ($trx->payment_method === 'tunai') {
                $grouped[$dateKey]['tunai'] += $trxTotal;
            } elseif ($trx->payment_method === 'qris') {
                $grouped[$dateKey]['qris'] += $trxTotal;
            } elseif ($trx->payment_method === 'transfer') {
                $grouped[$dateKey]['transfer'] += $trxTotal;
            }

            foreach ($trx->items as $item) {
                $grouped[$dateKey]['total_modal'] += (int) round((float) ($item->cost_price ?? 0)) * (int) $item->quantity;
            }
        }

        foreach ($closings as $closing) {
            $dateKey = $closing->closing_date->format('Y-m-d');
            if (!isset($grouped[$dateKey])) {
                $grouped[$dateKey] = [
                    'date'             => $dateKey,
                    'tunai'            => 0,
                    'qris'             => 0,
                    'transfer'         => 0,
                    'total'            => 0,
                    'total_modal'      => 0,
                    'keuntungan_kotor' => 0,
                    'has_selisih'      => false,
                    'selisih_tunai'    => 0,
                    'selisih_qris'     => 0,
                    'selisih_transfer' => 0,
                    'selisih'          => 0,
                    'notes'            => [],
                ];
            }

            $grouped[$dateKey]['has_selisih'] = true;

            $note = trim((string) ($closing->notes ?? ''));
            if ($note !== '') {
                $grouped[$dateKey]['notes'][] = $note;
            }

            foreach ($closing->details as $detail) {
                $diff = (int) round((float) $detail->difference);
                if ($detail->payment_method === 'tunai') {
                    $grouped[$dateKey]['selisih_tunai'] += $diff;
                } elseif ($detail->payment_method === 'qris') {
                    $grouped[$dateKey]['selisih_qris'] += $diff;
                } elseif ($detail->payment_method === 'transfer') {
                    $grouped[$dateKey]['selisih_transfer'] += $diff;
                }
            }
        }

        // 4. Urutkan kronologis dulu untuk memberi nomor laporan stabil (LP00001, LP00002, ...)
        ksort($grouped);

        $rows = new Collection();
        $seq = 1;
        foreach ($grouped as $dateKey => $row) {
            $row['report_number']    = 'LP' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $row['date_formatted']   = Carbon::parse($dateKey)->format('d/m/Y');
            $row['keuntungan_kotor'] = $row['total'] - $row['total_modal'];
            $row['selisih']          = $row['selisih_tunai'] + $row['selisih_qris'] + $row['selisih_transfer'];

            if ($row['has_selisih'] && !empty($row['notes'])) {
                $combined = implode(' · ', $row['notes']);
                $words = preg_split('/\s+/', trim($combined)) ?: [];
                $lines = array_map(fn($chunk) => implode(' ', $chunk), array_chunk($words, $wordsPerLine));
                $row['keterangan'] = implode("\n", $lines);
            } else {
                $row['keterangan'] = '-';
            }

            $rows->push($row);
            $seq++;
        }

        // 5. Filter pencarian (nomor laporan, tanggal, atau keterangan)
        if ($search !== null && $search !== '') {
            $rows = $rows->filter(function ($r) use ($search) {
                return str_contains(mb_strtolower($r['report_number']), $search)
                    || str_contains(mb_strtolower($r['date_formatted']), $search)
                    || str_contains(mb_strtolower($r['date']), $search)
                    || str_contains(mb_strtolower($r['keterangan']), $search);
            })->values();
        }

        // 6. Pengurutan (default terbaru di atas, atau terlama)
        if ($sort === 'oldest') {
            $rows = $rows->sortBy('date')->values();
        } else {
            $rows = $rows->sortByDesc('date')->values();
        }

        // 7. Hitung 6 Kartu Ringkasan sesuai baris aktif
        $summary = [
            'totalTunai'      => (int) $rows->sum('tunai'),
            'totalTransfer'   => (int) $rows->sum('transfer'),
            'totalQris'       => (int) $rows->sum('qris'),
            'totalPenjualan'  => (int) $rows->sum('total'),
            'keuntunganKotor' => (int) $rows->sum('keuntungan_kotor'),
            'totalSelisih'    => (int) $rows->where('has_selisih', true)->sum('selisih'),
        ];

        return [
            'rows'    => $rows,
            'summary' => $summary,
        ];
    }

    public function index(Request $request)
    {
        $data = $this->buildDailyReportData($request);

        return view('pages.laporan.index', array_merge(
            ['rows' => $data['rows']],
            $data['summary']
        ));
    }

    public function exportExcel(Request $request)
    {
        $data = $this->buildDailyReportData($request);
        $filename = 'Laporan-Penjualan-' . now()->format('Ymd-His') . '.xls';

        $html = view('pages.laporan.export-pdf', array_merge([
            'rows'    => $data['rows'],
            'filters' => $request->only(['start_date', 'end_date', 'search']),
            'isExcel' => true,
        ], $data['summary']))->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->buildDailyReportData($request, 5);

        $viewData = array_merge([
            'rows'    => $data['rows'],
            'filters' => $request->only(['start_date', 'end_date', 'search']),
            'isExcel' => false,
        ], $data['summary']);

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pages.laporan.export-pdf', $viewData)
                ->setPaper('a4', 'landscape');

            return $pdf->download('Laporan-Penjualan-' . now()->format('Ymd-His') . '.pdf');
        }

        return view('pages.laporan.export-pdf', $viewData);
    }
}
