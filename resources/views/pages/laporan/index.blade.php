@extends('layouts.app')
@section('header_title', 'LAPORAN')

@section('content')
@php
    $formatRp = function (int $val): string {
        return ($val < 0 ? '-Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
    };
@endphp

<style>
    .laporan-scroll::-webkit-scrollbar {
        width: 7px;
        height: 7px;
    }
    .laporan-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .laporan-scroll::-webkit-scrollbar-thumb {
        background-color: #2B8AA9;
        border-radius: 9999px;
    }
    .laporan-cards-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px 26px;
    }
    @media (max-width: 900px) {
        .laporan-cards-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 560px) {
        .laporan-cards-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div x-data="{
    filterOpen: {{ request()->hasAny(['start_date', 'end_date']) && (request('start_date') || request('end_date')) ? 'true' : 'false' }}
}" style="max-width: 1120px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px;">

    <!-- BAR ATAS: Filter, SORT, Export PDF, Export Excel, & Cari Transaksi -->
    <form method="GET" action="{{ route('laporan') }}" id="laporan-filter-form">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
            <!-- Kiri: Tombol Corong Filter + Tombol SORT -->
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" @click="filterOpen = !filterOpen" title="Filter Laporan"
                    style="width: 30px; height: 30px; border-radius: 7px; background-color: #D2E9F6; border: none; color: #0C546C; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                    <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                </button>

                <div style="display: inline-flex; align-items: center; background-color: #D2E9F6; border-radius: 8px; padding: 6px 12px; gap: 6px; color: #0C546C; font-size: 11.5px; font-weight: 700;">
                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                    </svg>
                    <span>SORT:</span>
                    <select name="sort" onchange="document.getElementById('laporan-filter-form').submit()"
                        style="background: transparent; border: none; outline: none; font-size: 11.5px; font-weight: 600; color: #0C546C; cursor: pointer;">
                        <option value="newest" {{ request('sort') !== 'oldest' ? 'selected' : '' }}>default</option>
                        <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>terlama</option>
                    </select>
                </div>
            </div>

            <!-- Kanan: Tombol Export PDF, Export Excel, & Search Pill "Cari Transaksi" -->
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                <a href="{{ route('laporan.export.pdf', request()->query()) }}" target="_blank"
                    style="display: inline-flex; align-items: center; gap: 6px; background-color: #FBD3CF; color: #8A1C16; padding: 7px 14px; border-radius: 8px; font-size: 11.5px; font-weight: 700; text-decoration: none;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export PDF</span>
                </a>

                <a href="{{ route('laporan.export.excel', request()->query()) }}"
                    style="display: inline-flex; align-items: center; gap: 6px; background-color: #CBE3B3; color: #3B5218; padding: 7px 14px; border-radius: 8px; font-size: 11.5px; font-weight: 700; text-decoration: none;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Export Excel</span>
                </a>

                <div style="position: relative; width: 250px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Transaksi"
                        style="width: 100%; background-color: #FFFFFF; border: 1.5px solid #5AA8BE; border-radius: 9999px; padding: 7px 38px 7px 16px; font-size: 12px; color: #0C546C; outline: none; box-sizing: border-box;">
                    <button type="submit" title="Cari"
                        style="position: absolute; top: 0; bottom: 0; right: 12px; display: flex; align-items: center; background: transparent; border: none; color: #0C546C; cursor: pointer;">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Panel Filter Tanggal (Muncul saat tombol corong diklik) -->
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
            </div>

            <div style="margin-top: 12px; display: flex; align-items: center; gap: 8px;">
                <button type="submit"
                    style="background-color: #0C546C; color: #FFFFFF; padding: 7px 18px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; border: none; cursor: pointer;">
                    Terapkan
                </button>
                <a href="{{ route('laporan') }}"
                    style="background-color: #F1F5F9; color: #475569; padding: 7px 16px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; text-decoration: none;">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- 6 KARTU RINGKASAN (2 BARIS x 3 KOLOM — PERSIS MOCKUP) -->
    <div class="laporan-cards-grid">
        <!-- 1. Tunai (Hijau Pastel) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #DCE8D1; overflow: hidden;">
            <div style="background-color: #CBE3B3; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #3B5218;">
                Tunai
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #4A6B2C;">
                {{ $formatRp($totalTunai) }}
            </div>
        </div>

        <!-- 2. Transfer (Oranye Pastel) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #F6D29E; overflow: hidden;">
            <div style="background-color: #FBC47C; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #663604;">
                Transfer
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #7A4407;">
                {{ $formatRp($totalTransfer) }}
            </div>
        </div>

        <!-- 3. QRIS (Biru Muda Pastel) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #C6E2F5; overflow: hidden;">
            <div style="background-color: #CBE4F6; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #144A6E;">
                QRIS
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #0C4A6E;">
                {{ $formatRp($totalQris) }}
            </div>
        </div>

        <!-- 4. Total Penjualan (Teal) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #C6E2EE; overflow: hidden;">
            <div style="background-color: #499EB8; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #FFFFFF;">
                Total Penjualan
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #0C546C;">
                {{ $formatRp($totalPenjualan) }}
            </div>
        </div>

        <!-- 5. Keuntungan Kotor (Kuning Pastel) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #F3E5AB; overflow: hidden;">
            <div style="background-color: #FCE99F; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #5C4908;">
                Keuntungan Kotor
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #192E63;">
                {{ $formatRp($keuntunganKotor) }}
            </div>
        </div>

        <!-- 6. Selisih (Merah Muda Pastel) -->
        <div style="background-color: #FFFFFF; border-radius: 20px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border: 1px solid #F3D1CE; overflow: hidden;">
            <div style="background-color: #FBD3CF; padding: 9px 22px; font-size: 18px; font-weight: 700; color: #7C1D18;">
                Selisih
            </div>
            <div style="padding: 16px 22px 22px 22px; font-size: 22px; font-weight: 800; color: #B81414;">
                {{ $formatRp($totalSelisih) }}
            </div>
        </div>
    </div>

    <!-- TABEL LAPORAN HARIAN (Scroll Vertikal & Horizontal untuk Kolom Keterangan) -->
    <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
        <div class="laporan-scroll" style="max-height: 290px; overflow-y: auto; overflow-x: auto;">
            <table style="width: 100%; min-width: 1360px; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr style="background-color: #2B8AA9; color: #FFFFFF; font-weight: 700; font-size: 13.5px;">
                        <th style="padding: 14px 18px 14px 32px; white-space: nowrap; width: 100px;">No</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 115px;">Tanggal</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 120px;">Tunai</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 120px;">QRIS</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 120px;">Transfer</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 120px;">Total</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 155px;">Keuntungan Kotor</th>
                        <th style="padding: 14px 18px; white-space: nowrap; width: 130px;">Selisih</th>
                        <th style="padding: 14px 32px 14px 18px; white-space: nowrap; min-width: 360px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $idx => $row)
                        <tr style="background-color: {{ $idx % 2 === 0 ? '#FFFFFF' : '#FAF2DE' }};">
                            <td style="padding: 13px 18px 13px 32px; font-weight: 500; color: #6B7280; white-space: nowrap;">
                                {{ $row['report_number'] }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $row['date_formatted'] }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $formatRp($row['tunai']) }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $formatRp($row['qris']) }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $formatRp($row['transfer']) }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $formatRp($row['total']) }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $formatRp($row['keuntungan_kotor']) }}
                            </td>
                            <td style="padding: 13px 18px; color: #6B7280; white-space: nowrap;">
                                {{ $row['has_selisih'] ? $formatRp($row['selisih']) : '-' }}
                            </td>
                            <td style="padding: 13px 32px 13px 18px; color: #6B7280; line-height: 1.5; min-width: 320px; max-width: 360px; white-space: pre-line; word-break: break-word;">
                                {{ $row['keterangan'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 60px 20px; text-align: center; color: #94A3B8;">
                                Belum ada data laporan transaksi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
