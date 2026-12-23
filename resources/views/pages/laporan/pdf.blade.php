<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - Toko Bahan Kue Jati Jajar</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        .header { width: 100%; border-bottom: 2px solid #0C546C; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .store-title { font-size: 16px; font-weight: bold; color: #0C546C; margin: 0; }
        .report-subtitle { font-size: 12px; font-weight: bold; color: #F05D0C; margin: 2px 0 6px 0; }
        .meta { font-size: 10px; color: #444; line-height: 1.5; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .summary-table td { border: 1px solid #D9D9D9; padding: 6px 8px; background: #FFFBF1; }
        .summary-label { font-size: 9px; color: #555; text-transform: uppercase; }
        .summary-val { font-size: 12px; font-weight: bold; color: #4E2A05; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background-color: #2B8AA9; color: #fff; text-align: left; padding: 7px 8px; font-size: 10px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #D9D9D9; padding: 6px 8px; font-size: 10px; }
        table.data tr:nth-child(even) { background-color: #FFFBF1; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 70px; vertical-align: middle;">
                    @if(file_exists(public_path('images/logo-jatijajar.png')))
                        <img src="{{ public_path('images/logo-jatijajar.png') }}" style="height: 52px;">
                    @endif
                </td>
                <td style="vertical-align: middle;">
                    <div class="store-title">TOKO BAHAN KUE JATI JAJAR</div>
                    <div class="report-subtitle">LAPORAN PENJUALAN</div>
                    <div class="meta">
                        <strong>Periode:</strong> {{ $filters['period_label'] }}<br>
                        <strong>Filter Aktif:</strong> {{ $filters['filter_label'] }}<br>
                        <strong>Waktu Cetak:</strong> {{ $printed_at }} WIB
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Total Penjualan</div>
                <div class="summary-val">Rp {{ number_format($summary['total_sales'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Tunai</div>
                <div class="summary-val">Rp {{ number_format($summary['total_tunai'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">QRIS</div>
                <div class="summary-val">Rp {{ number_format($summary['total_qris'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="summary-label">Transfer</div>
                <div class="summary-val">Rp {{ number_format($summary['total_transfer'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>No Transaksi</th>
                <th>Tanggal & Waktu</th>
                <th>Petugas</th>
                <th class="text-center">Metode</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row['transaction_number'] }}</strong></td>
                    <td>{{ $row['transacted_at']->format('d/m/Y H.i') }}</td>
                    <td>{{ $row['cashier_name'] }}</td>
                    <td class="text-center">{{ strtoupper($row['payment_method']) }}</td>
                    <td class="text-right">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
