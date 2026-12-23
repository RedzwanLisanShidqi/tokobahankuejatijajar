@extends('layouts.app')
@section('header_title', 'DASHBOARD')

@section('content')
<div class="max-w-5xl space-y-8">
    <!-- 3 Kartu Ringkasan -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Total Pemasukan Hari Ini -->
        <div class="bg-white rounded-[22px] shadow-[0_3px_10px_rgba(0,0,0,0.06)] border border-gray-200/80 overflow-hidden">
            <div class="bg-[#F99D3B] px-5 py-2 text-[#4E2A05] text-xs font-semibold">
                Total Pemasukan Hari Ini
            </div>
            <div class="px-6 py-5">
                <div class="text-2xl md:text-3xl font-extrabold text-[#663604]">
                    Rp {{ number_format($totalSalesToday, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Keuntungan Kotor -->
        <div class="bg-white rounded-[22px] shadow-[0_3px_10px_rgba(0,0,0,0.06)] border border-gray-200/80 overflow-hidden">
            <div class="bg-[#FDC36D] px-5 py-2 text-[#4E2A05] text-xs font-semibold">
                Keuntungan Kotor
            </div>
            <div class="px-6 py-5">
                <div class="text-2xl md:text-3xl font-extrabold text-[#663604]">
                    Rp {{ number_format($grossProfitToday ?? 0, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Transaksi Hari Ini -->
        <div class="bg-white rounded-[22px] shadow-[0_3px_10px_rgba(0,0,0,0.06)] border border-gray-200/80 overflow-hidden">
            <div class="bg-[#FDE293] px-5 py-2 text-[#4E2A05] text-xs font-semibold">
                Transaksi Hari Ini
            </div>
            <div class="px-6 py-5">
                <div class="text-2xl md:text-3xl font-extrabold text-[#663604]">
                    {{ $transactionsTodayCount }}
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Transaksi -->
    <div class="space-y-3">
        <h2 class="text-lg font-extrabold text-[#0C546C]">Riwayat Transaksi</h2>

        <div class="bg-white rounded-[22px] shadow-[0_3px_10px_rgba(0,0,0,0.05)] border border-gray-200/90 overflow-hidden">
            <div class="max-h-[300px] overflow-y-auto">
                <table class="w-full text-left border-collapse text-xs md:text-sm">
                    <thead class="sticky top-0 z-10">
                        <tr class="bg-[#499EB8] text-white font-bold">
                            <th class="py-3.5 px-8">No</th>
                            <th class="py-3.5 px-6">Waktu</th>
                            <th class="py-3.5 px-6 text-center">Metode</th>
                            <th class="py-3.5 px-8 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($latestTransactions as $idx => $trx)
                            <tr class="{{ $idx % 2 === 0 ? 'bg-white' : 'bg-[#FAF2DE]' }}">
                                <td class="py-3 px-8 font-medium text-[#2B8AA9]">{{ $trx->transaction_number }}</td>
                                <td class="py-3 px-6 text-[#2B8AA9]">{{ $trx->transacted_at->format('H.i') }}</td>
                                <td class="py-3 px-6 text-center">
                                    @php
                                        $badgeClass = match($trx->payment_method) {
                                            'tunai' => 'bg-[#CBE3B3] text-[#4A6B2C]',
                                            'qris' => 'bg-[#C4E1F6] text-[#1D5B84]',
                                            default => 'bg-[#F7C379] text-[#7A4407]',
                                        };
                                    @endphp
                                    <span class="inline-block min-w-[76px] px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                                        {{ $trx->payment_method === 'qris' ? 'QRIS' : ucfirst($trx->payment_method) }}
                                    </span>
                                </td>
                                <td class="py-3 px-8 text-right font-medium text-[#2B8AA9]">
                                    Rp {{ number_format($trx->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-gray-400">Belum ada transaksi hari ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
