@extends('layouts.app')
@section('header_title', 'DASHBOARD')

@section('content')
@php
    $isPemilik = auth()->user()?->isPemilik() ?? false;

    $daftarTransaksi = $recentTransactions
        ?? $todayTransactions
        ?? $latestTransactions
        ?? $transactions
        ?? \App\Models\Transaction::query()
            ->when(!$isPemilik, fn($q) => $q->where('user_id', auth()->id()))
            ->whereDate('transacted_at', today())
            ->orderByDesc('transacted_at')
            ->orderByDesc('id')
            ->get();

    $jumlahTransaksiHariIni = $todayTransactionsCount
        ?? $transactionsTodayCount
        ?? $transaksiHariIni
        ?? \App\Models\Transaction::query()
            ->when(!$isPemilik, fn($q) => $q->where('user_id', auth()->id()))
            ->whereDate('transacted_at', today())
            ->count();
@endphp

<style>
    .dashboard-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .dashboard-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .dashboard-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }
</style>

<div style="max-width: 1120px; margin: 0 auto; display: flex; flex-direction: column; gap: 26px;">

    <!-- KARTU RINGKASAN: Transaksi Hari Ini (Persis Mockup) -->
    <div>
        <div style="width: 225px; max-width: 100%; background-color: #FFFFFF; border-radius: 18px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.06); border: 1px solid #F3E5AB; overflow: hidden;">
            <div style="background-color: #FCE99F; padding: 8px 18px; font-size: 11.5px; font-weight: 700; color: #5C4908;">
                Transaksi Hari Ini
            </div>
            <div style="padding: 12px 18px 16px 18px; font-size: 28px; font-weight: 800; color: #663604; line-height: 1.15;">
                {{ number_format($jumlahTransaksiHariIni, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <!-- BAGIAN RIWAYAT TRANSAKSI -->
    <div>
        <h2 style="font-size: 18px; font-weight: 800; color: #0C546C; margin: 0 0 12px 0;">
            Riwayat Transaksi
        </h2>

        <!-- Kontainer Tabel Riwayat Transaksi (Persis Mockup) -->
        <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
            <div class="dashboard-scroll" style="height: 290px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                    <thead style="position: sticky; top: 0; z-index: 10;">
                        <tr style="background-color: #499EB8; color: #FFFFFF; font-weight: 700; font-size: 13px;">
                            <th style="padding: 13px 20px 13px 54px;">No</th>
                            <th style="padding: 13px 20px;">Waktu</th>
                            <th style="padding: 13px 20px;">Metode</th>
                            <th style="padding: 13px 54px 13px 20px;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftarTransaksi as $idx => $trx)
                            @php
                                $badgeStyle = match($trx->payment_method) {
                                    'tunai' => 'background-color: #CBE3B3; color: #3B5218;',
                                    'qris' => 'background-color: #CBE4F6; color: #144A6E;',
                                    default => 'background-color: #FBC47C; color: #663604;',
                                };
                            @endphp
                            <tr style="background-color: {{ $idx % 2 === 0 ? '#FFFFFF' : '#FAF2DE' }};">
                                <td style="padding: 11px 20px 11px 54px; font-weight: 500; color: #2B8AA9;">
                                    {{ $trx->transaction_number }}
                                </td>
                                <td style="padding: 11px 20px; color: #2B8AA9;">
                                    {{ $trx->transacted_at->format('H.i') }}
                                </td>
                                <td style="padding: 11px 20px;">
                                    <span style="{{ $badgeStyle }} display: inline-block; min-width: 68px; text-align: center; padding: 3px 12px; border-radius: 9999px; font-size: 11px; font-weight: 600;">
                                        {{ $trx->payment_method === 'qris' ? 'QRIS' : ucfirst($trx->payment_method) }}
                                    </span>
                                </td>
                                <td style="padding: 11px 54px 11px 20px; font-weight: 500; color: #2B8AA9;">
                                    Rp {{ number_format($trx->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" style="padding: 60px 20px; text-align: center; color: #94A3B8;">
                                    Belum ada transaksi hari ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
