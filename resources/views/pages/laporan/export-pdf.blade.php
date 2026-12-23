<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - Toko Bahan Kue Jati Jajar</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #1E293B;
            font-size: 11px;
            margin: 0;
            padding: {{ !empty($isExcel) ? '0' : '14px' }};
        }
        .header {
            border-bottom: 2px solid #0C546C;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 16px;
            color: #0C546C;
            text-transform: uppercase;
        }
        .header p {
            margin: 4px 0 0 0;
            font-size: 10.5px;
            color: #475569;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-table td {
            border: 1px solid #CBD5E1;
            padding: 7px 9px;
            width: 16.66%;
            vertical-align: top;
        }
        .summary-label {
            font-size: 9.5px;
            font-weight: bold;
            color: #475569;
            margin-bottom: 3px;
        }
        .summary-value {
            font-size: 12px;
            font-weight: bold;
            color: #0C546C;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .data-table th {
            background-color: #2B8AA9;
            color: #FFFFFF;
            font-weight: bold;
            text-align: left;
            padding: 7px 6px;
            border: 1px solid #247590;
            font-size: 9.5px;
            white-space: nowrap;
        }
        .data-table td {
            padding: 6px 6px;
            border: 1px solid #CBD5E1;
            font-size: 9.5px;
            vertical-align: top;
        }
        .nowrap {
            white-space: nowrap;
        }
        .keterangan-cell {
            white-space: pre-line;
            word-wrap: break-word;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .data-table tr:nth-child(even) td {
            background-color: #FAF2DE;
        }
        .text-right {
            text-align: right;
        }
        .footer-note {
            margin-top: 12px;
            font-size: 9.5px;
            color: #64748B;
            text-align: right;
        }
    </style>
</head>
<body @if(empty($isExcel) && !class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) onload="window.print()" @endif>
@php
    $formatRp = function (int $val): string {
        return ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
    };
@endphp

    <div class="header">
        <h1>TOKO BAHAN KUE JATI JAJAR — LAPORAN PENJUALAN HARIAN</h1>
        <p>
            Periode:
            <strong>
                {{ !empty($filters['start_date']) ? \Carbon\Carbon::parse($filters['start_date'])->format('d/m/Y') : 'Awal' }}
                s/d
                {{ !empty($filters['end_date']) ? \Carbon\Carbon::parse($filters['end_date'])->format('d/m/Y') : 'Sekarang' }}
            </strong>
            @if(!empty($filters['search']))
                &nbsp;|&nbsp; Pencarian: <strong>{{ $filters['search'] }}</strong>
            @endif
        </p>
    </div>

    <table class="summary-table">
        <tr>
            <td style="background-color: #CBE3B3;">
                <div class="summary-label">Tunai</div>
                <div class="summary-value" style="color: #3B5218;">{{ $formatRp($totalTunai) }}</div>
            </td>
            <td style="background-color: #FBC47C;">
                <div class="summary-label">Transfer</div>
                <div class="summary-value" style="color: #663604;">{{ $formatRp($totalTransfer) }}</div>
            </td>
            <td style="background-color: #CBE4F6;">
                <div class="summary-label">QRIS</div>
                <div class="summary-value" style="color: #0C4A6E;">{{ $formatRp($totalQris) }}</div>
            </td>
            <td style="background-color: #D2E9F6;">
                <div class="summary-label">Total Penjualan</div>
                <div class="summary-value" style="color: #0C546C;">{{ $formatRp($totalPenjualan) }}</div>
            </td>
            <td style="background-color: #FCE99F;">
                <div class="summary-label">Keuntungan Kotor</div>
                <div class="summary-value" style="color: #192E63;">{{ $formatRp($keuntunganKotor) }}</div>
            </td>
            <td style="background-color: #FBD3CF;">
                <div class="summary-label">Selisih</div>
                <div class="summary-value" style="color: #B81414;">{{ $formatRp($totalSelisih) }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 7%;">No</th>
                <th style="width: 9%;">Tanggal</th>
                <th class="text-right" style="width: 10%;">Tunai</th>
                <th class="text-right" style="width: 10%;">QRIS</th>
                <th class="text-right" style="width: 10%;">Transfer</th>
                <th class="text-right" style="width: 11%;">Total</th>
                <th class="text-right" style="width: 12%;">Keuntungan Kotor</th>
                <th class="text-right" style="width: 10%;">Selisih</th>
                <th style="width: 21%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="nowrap">{{ $row['report_number'] }}</td>
                    <td class="nowrap">{{ $row['date_formatted'] }}</td>
                    <td class="text-right nowrap">{{ $formatRp($row['tunai']) }}</td>
                    <td class="text-right nowrap">{{ $formatRp($row['qris']) }}</td>
                    <td class="text-right nowrap">{{ $formatRp($row['transfer']) }}</td>
                    <td class="text-right nowrap">{{ $formatRp($row['total']) }}</td>
                    <td class="text-right nowrap">{{ $formatRp($row['keuntungan_kotor']) }}</td>
                    <td class="text-right nowrap">{{ $row['has_selisih'] ? $formatRp($row['selisih']) : '-' }}</td>
                    <td class="keterangan-cell">{{ $row['keterangan'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; padding: 18px; color: #64748B;">
                        Tidak ada data laporan pada periode/filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        Dicetak pada: {{ now()->format('d/m/Y H:i') }} WIB · Total {{ $rows->count() }} hari laporan
    </div>

</body>
</html>
