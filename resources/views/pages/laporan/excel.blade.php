<table>
    <tr>
        <td colspan="5" style="font-weight: bold; font-size: 14px;">TOKO BAHAN KUE JATI JAJAR - LAPORAN PENJUALAN</td>
    </tr>
    <tr>
        <td colspan="5">Periode: {{ $filters['period_label'] }}</td>
    </tr>
    <tr>
        <td colspan="5">Filter: {{ $filters['filter_label'] }}</td>
    </tr>
    <tr>
        <td colspan="5">Waktu Cetak: {{ $printed_at }} WIB</td>
    </tr>
    <tr><td colspan="5"></td></tr>
    <tr>
        <th style="font-weight: bold; background-color: #2B8AA9; color: #FFFFFF;">No Transaksi</th>
        <th style="font-weight: bold; background-color: #2B8AA9; color: #FFFFFF;">Tanggal & Waktu</th>
        <th style="font-weight: bold; background-color: #2B8AA9; color: #FFFFFF;">Petugas</th>
        <th style="font-weight: bold; background-color: #2B8AA9; color: #FFFFFF;">Metode</th>
        <th style="font-weight: bold; background-color: #2B8AA9; color: #FFFFFF;">Total (Rp)</th>
    </tr>
    @foreach($rows as $row)
        <tr>
            <td>{{ $row['transaction_number'] }}</td>
            <td>{{ $row['transacted_at']->format('d/m/Y H.i') }}</td>
            <td>{{ $row['cashier_name'] }}</td>
            <td>{{ strtoupper($row['payment_method']) }}</td>
            <td>{{ $row['total'] }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="4" style="font-weight: bold;">TOTAL PENJUALAN</td>
        <td style="font-weight: bold;">{{ $summary['total_sales'] }}</td>
    </tr>
</table>
