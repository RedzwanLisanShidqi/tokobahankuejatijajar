@extends('layouts.app')
@section('header_title', 'RIWAYAT TRANSAKSI')

@section('content')
<style>
    /* Custom Scrollbar Teal sesuai Mockup */
    .riwayat-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .riwayat-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .riwayat-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }

    /* Area Cetak Struk Thermal 80mm (Ukuran Kasir / Indomaret) */
    #riwayat-receipt-print {
        display: none;
    }
    @media print {
        @page {
            size: 80mm auto;
            margin: 0;
        }
        html, body {
            width: 80mm !important;
            height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
        }
        body * {
            visibility: hidden !important;
        }
        #riwayat-receipt-print, #riwayat-receipt-print * {
            visibility: visible !important;
        }
        #riwayat-receipt-print {
            display: block !important;
            position: absolute;
            left: 0;
            top: 0;
            width: 80mm;
            padding: 4mm 5mm;
            box-sizing: border-box;
            background: #fff;
            color: #000;
            font-family: monospace;
            font-size: 12px;
        }
    }
</style>

<div x-data="{
    filterOpen: {{ request()->hasAny(['start_date', 'end_date', 'payment_method', 'user_id']) && (request('start_date') || request('end_date') || request('payment_method') || request('user_id')) ? 'true' : 'false' }},
    detailModalOpen: false,
    loadingDetail: false,
    detail: null,

    formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num || 0);
    },

    formatRupiahNoSpace(num) {
        return 'Rp' + this.formatNumber(num);
    },

    formatRupiahSpace(num) {
        return 'Rp ' + this.formatNumber(num);
    },

    async openDetail(id) {
        this.detailModalOpen = true;
        this.loadingDetail = true;
        this.detail = null;
        try {
            const res = await fetch('/riwayat-transaksi/' + id, {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                this.detail = await res.json();
            }
        } finally {
            this.loadingDetail = false;
        }
    },

    printReceipt() {
        window.print();
    }
}" style="max-width: 1120px; margin: 0 auto;">

    <!-- Bar Atas: Search Pill, Jumlah Transaksi, & Tombol Sort -->
    <form method="GET" action="{{ route('riwayat') }}" id="riwayat-filter-form">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px;">
            <!-- Kiri: Input Cari Riwayat + Teks Total Transaksi -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="position: relative; width: 270px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Riwayat"
                        style="width: 100%; background-color: #FFFFFF; border: 1.5px solid #5AA8BE; border-radius: 9999px; padding: 7px 38px 7px 16px; font-size: 12px; color: #0C546C; outline: none; box-sizing: border-box;">
                    <button type="submit" title="Cari"
                        style="position: absolute; top: 0; bottom: 0; right: 12px; display: flex; align-items: center; background: transparent; border: none; color: #0C546C; cursor: pointer;">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>

                <span style="font-size: 11.5px; color: #7C9AA6; font-weight: 500;">
                    {{ $transactions->total() }} Transaksi
                </span>
            </div>

            <!-- Kanan: Tombol SORT -->
            <div style="display: flex; align-items: center;">
                <div style="position: relative; display: inline-flex; align-items: center; background-color: #D2E9F6; border-radius: 8px; padding: 6px 12px; gap: 6px; color: #0C546C; font-size: 11.5px; font-weight: 700;">
                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                    </svg>
                    <span>SORT:</span>
                    <select name="sort" onchange="document.getElementById('riwayat-filter-form').submit()"
                        style="background: transparent; border: none; outline: none; font-size: 11.5px; font-weight: 600; color: #0C546C; cursor: pointer; padding-right: 4px;">
                        <option value="newest" {{ request('sort') !== 'oldest' ? 'selected' : '' }}>default</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>terlama</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Baris Kedua: Tombol Ikon Corong Filter -->
        <div style="margin-bottom: 12px;">
            <button type="button" @click="filterOpen = !filterOpen" title="Filter Riwayat"
                style="width: 30px; height: 30px; border-radius: 7px; background-color: #D2E9F6; border: none; color: #0C546C; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
            </button>

            <!-- Panel Filter Lanjutan (Muncul saat tombol corong diklik) -->
            <div x-show="filterOpen" x-cloak x-transition
                style="margin-top: 10px; background-color: #FFFFFF; border: 1px solid #C6E2EE; border-radius: 18px; padding: 14px 18px; box-shadow: 0 3px 10px rgba(12,84,108,0.06);">
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px;">
                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                    </div>

                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                    </div>

                    @if($canViewAll)
                        <div>
                            <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Petugas</label>
                            <select name="user_id"
                                style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                                <option value="">Semua Petugas</option>
                                @foreach($users as $u)
                                    <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Metode</label>
                        <select name="payment_method"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                            <option value="">Semua Metode</option>
                            <option value="tunai" {{ request('payment_method') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                            <option value="qris" {{ request('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                            <option value="transfer" {{ request('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 12px; display: flex; align-items: center; gap: 8px;">
                    <button type="submit"
                        style="background-color: #0C546C; color: #FFFFFF; padding: 7px 18px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; border: none; cursor: pointer;">
                        Terapkan
                    </button>
                    <a href="{{ route('riwayat') }}"
                        style="background-color: #F1F5F9; color: #475569; padding: 7px 16px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; text-decoration: none;">
                        Reset
                    </a>
                </div>
            </div>
        </div>
    </form>

    <!-- Kontainer Tabel Riwayat Transaksi (Persis Mockup) -->
    <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
        <div class="riwayat-scroll" style="height: 410px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr style="background-color: #499EB8; color: #FFFFFF; font-weight: 700;">
                        <th style="padding: 13px 20px 13px 36px;">No</th>
                        <th style="padding: 13px 16px;">Waktu</th>
                        <th style="padding: 13px 16px;">Petugas</th>
                        <th style="padding: 13px 16px;">Metode</th>
                        <th style="padding: 13px 16px; text-align: right;">Total</th>
                        <th style="padding: 13px 36px 13px 16px; width: 110px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $idx => $trx)
                        <tr style="background-color: {{ $idx % 2 === 0 ? '#FFFFFF' : '#FAF2DE' }};">
                            <td style="padding: 11px 20px 11px 36px; font-weight: 500; color: #2B8AA9;">
                                {{ $trx->transaction_number }}
                            </td>
                            <td style="padding: 11px 16px; color: #2B8AA9;">
                                {{ $trx->transacted_at->format('H.i') }}
                            </td>
                            <td style="padding: 11px 16px; color: #2B8AA9;">
                                {{ $trx->user->name ?? '-' }}
                            </td>
                            <td style="padding: 11px 16px;">
                                @php
                                    $badgeStyle = match($trx->payment_method) {
                                        'tunai' => 'background-color: #CBE3B3; color: #4A6B2C;',
                                        'qris' => 'background-color: #C4E1F6; color: #1D5B84;',
                                        default => 'background-color: #F7C379; color: #7A4407;',
                                    };
                                @endphp
                                <span style="{{ $badgeStyle }} display: inline-block; min-width: 68px; text-align: center; padding: 3px 12px; border-radius: 9999px; font-size: 11px; font-weight: 600;">
                                    {{ $trx->payment_method === 'qris' ? 'QRIS' : ucfirst($trx->payment_method) }}
                                </span>
                            </td>
                            <td style="padding: 11px 16px; text-align: right; font-weight: 500; color: #2B8AA9;">
                                Rp {{ number_format($trx->total, 0, ',', '.') }}
                            </td>
                            <td style="padding: 11px 36px 11px 16px; text-align: right;">
                                <button type="button" @click="openDetail({{ $trx->id }})"
                                    style="background-color: #F7B155; color: #663604; padding: 4px 18px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; border: none; cursor: pointer;">
                                    DETAIL
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 60px 16px; text-align: center; color: #94A3B8;">
                                Belum ada riwayat transaksi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div style="padding: 10px 24px; background-color: #FFFFFF; border-top: 1px solid #E2E8F0;">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Transaksi (Terkunci di Tengah Layar) -->
    <div x-show="detailModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div @click.away="detailModalOpen = false"
                 style="background-color: #FFFFFF; width: 100%; max-width: 490px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20); overflow: hidden;">

                <!-- Header Teal Modal -->
                <div style="background-color: #499EB8; padding: 18px 28px; color: #FFFFFF; font-size: 20px; font-weight: 800; display: flex; align-items: center;">
                    <span x-text="detail ? (detail.transaction_number + ' · ' + (detail.payment_method_raw === 'qris' ? 'QRIS' : (detail.payment_method_raw === 'transfer' ? 'Transfer' : 'Tunai'))) : 'Detail Transaksi'"></span>
                </div>

                <!-- Isi Modal -->
                <div style="padding: 22px 28px 28px 28px;">
                    <template x-if="loadingDetail">
                        <div style="text-align: center; color: #64748B; padding: 40px 0; font-size: 13px;">
                            Memuat rincian transaksi...
                        </div>
                    </template>

                    <template x-if="!loadingDetail && detail">
                        <div>
                            <!-- Daftar Item (3 Kolom: Nama Barang | Qty x Harga | Subtotal) -->
                            <div class="riwayat-scroll" style="max-height: 235px; overflow-y: auto; padding-right: 8px; display: flex; flex-direction: column; gap: 11px;">
                                <template x-for="(item, i) in detail.items" :key="i">
                                    <div style="display: grid; grid-template-columns: 1.4fr 1fr 0.9fr; align-items: center; gap: 8px; font-size: 13px; color: #2B8AA9;">
                                        <div style="font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="item.product_name"></div>
                                        <div style="text-align: left;" x-text="item.quantity + ' x ' + formatRupiahNoSpace(item.selling_price)"></div>
                                        <div style="text-align: right; font-weight: 500;" x-text="formatRupiahSpace(item.subtotal)"></div>
                                    </div>
                                </template>
                            </div>

                            <!-- Garis Pemisah -->
                            <div style="border-top: 1px solid #96C8D8; margin: 18px 0 14px 0;"></div>

                            <!-- Baris Total -->
                            <div style="display: flex; justify-content: space-between; align-items: center; padding-right: 14px;">
                                <span style="font-size: 21px; font-weight: 800; color: #0C546C;">Total</span>
                                <span style="font-size: 21px; font-weight: 800; color: #0C546C;" x-text="formatRupiahNoSpace(detail.total)"></span>
                            </div>

                            <!-- Baris Uang Diterima & Kembalian (Khusus Tunai; QRIS & Transfer tidak tampil) -->
                            <template x-if="detail.payment_method_raw === 'tunai'">
                                <div style="margin-top: 8px; font-size: 13px; color: #0C546C; font-weight: 500;">
                                    Uang diterima <span x-text="formatRupiahNoSpace(detail.amount_received)"></span> · kembalian <span x-text="formatRupiahNoSpace(detail.change_amount)"></span>
                                </div>
                            </template>

                            <!-- Tombol Cetak & Kembali di Bawah Tengah -->
                            <div style="margin-top: 26px; display: flex; justify-content: center; align-items: center; gap: 14px;">
                                <button type="button" @click="printReceipt()"
                                    style="background-color: #FFFFFF; color: #0C546C; border: 2px solid #0C546C; padding: 8px 34px; border-radius: 9999px; font-size: 13px; font-weight: 700; cursor: pointer;">
                                    Cetak
                                </button>
                                <button type="button" @click="detailModalOpen = false"
                                    style="background-color: #499EB8; color: #FFFFFF; border: none; padding: 10px 32px; border-radius: 9999px; font-size: 13px; font-weight: 700; cursor: pointer;">
                                    Kembali
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Area Struk Print dari Riwayat -->
    <div id="riwayat-receipt-print">
        <template x-if="detail">
            <div>
                <div style="text-align:center; font-weight:bold; font-size:14px;">TOKO BAHAN KUE JATI JAJAR</div>
                <div style="text-align:center; font-size:11px; margin-bottom:8px;">Struk Pembelian</div>
                <div style="border-top:1px dashed #000; padding-top:4px; font-size:11px;">
                    <div>No: <span x-text="detail.transaction_number"></span></div>
                    <div>Waktu: <span x-text="detail.transacted_at"></span></div>
                    <div>Kasir: <span x-text="detail.cashier"></span></div>
                    <div>Metode: <span x-text="detail.payment_method"></span></div>
                </div>
                <div style="border-top:1px dashed #000; border-bottom:1px dashed #000; margin:6px 0; padding:6px 0;">
                    <template x-for="(it, i) in detail.items" :key="i">
                        <div style="margin-bottom:4px;">
                            <div style="font-weight:bold;" x-text="it.product_name"></div>
                            <div style="display:flex; justify-content:space-between;">
                                <span x-text="it.quantity + ' x ' + formatRupiahSpace(it.selling_price)"></span>
                                <span x-text="formatRupiahSpace(it.subtotal)"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div style="display:flex; justify-content:space-between; font-weight:bold; font-size:13px;">
                    <span>TOTAL</span>
                    <span x-text="formatRupiahSpace(detail.total)"></span>
                </div>
                <template x-if="detail.payment_method_raw === 'tunai'">
                    <div style="margin-top:4px; font-size:11px;">
                        <div style="display:flex; justify-content:space-between;">
                            <span>Tunai</span>
                            <span x-text="formatRupiahSpace(detail.amount_received)"></span>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span>Kembalian</span>
                            <span x-text="formatRupiahSpace(detail.change_amount)"></span>
                        </div>
                    </div>
                </template>
                <div style="text-align:center; margin-top:10px; font-size:11px;">Terima kasih telah berbelanja!</div>
            </div>
        </template>
    </div>
</div>
@endsection
