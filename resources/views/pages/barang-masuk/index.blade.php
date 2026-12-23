@extends('layouts.app')
@section('header_title', 'BARANG MASUK')

@section('content')
<style>
    .bm-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .bm-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .bm-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }
    .no-spinner::-webkit-inner-spin-button,
    .no-spinner::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .no-spinner {
        -moz-appearance: textfield;
    }
</style>

<div x-data="{
    products: @js($products->map(fn($p) => ['id' => $p->id, 'name' => $p->name, 'code' => $p->code])),
    productSearch: '{{ old('product_search', '') }}',
    selectedProductId: '{{ old('product_id', '') }}',
    dropdownOpen: false,
    filterOpen: {{ request()->hasAny(['supplier_id', 'start_date', 'end_date']) && (request('supplier_id') || request('start_date') || request('end_date')) ? 'true' : 'false' }},
    modalCostOpen: false,
    modalCostAction: '',
    modalCostProduct: '',
    modalCostValue: '',

    get filteredProductOptions() {
        if (!this.productSearch.trim()) return this.products;
        const q = this.productSearch.toLowerCase();
        return this.products.filter(p => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q));
    },

    selectProduct(p) {
        this.selectedProductId = p.id;
        this.productSearch = p.name;
        this.dropdownOpen = false;
    },

    openCostModal(id, productName) {
        this.modalCostAction = '/barang-masuk/' + id + '/modal';
        this.modalCostProduct = productName;
        this.modalCostValue = '';
        this.modalCostOpen = true;
    }
}" style="max-width: 1120px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px;">

    <!-- Notifikasi Sukses / Error -->
    @if (session('success'))
        <div style="background-color: #D4E8B4; border: 1.5px solid #4B6423; color: #3B5218; padding: 10px 20px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; text-align: center;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background-color: #FDEAEA; border: 2px dashed #A61C1C; color: #A61C1C; padding: 10px 20px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; text-align: center;">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- KARTU ATAS: Form Input Barang Masuk (Persis Mockup Oranye #FBC47C) -->
    <div style="background-color: #FBC47C; border-radius: 22px; padding: 24px 32px 22px 32px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);">
        <form action="{{ route('barang-masuk.store') }}" method="POST">
            @csrf
            <input type="hidden" name="product_id" x-model="selectedProductId">

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px 36px;">
                <!-- KOLOM KIRI -->
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <!-- Input Barang (Pil Putih dengan Autocomplete) -->
                    <div style="position: relative;">
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">
                            Barang
                        </label>
                        <input type="text"
                            name="product_search"
                            x-model="productSearch"
                            @focus="dropdownOpen = true"
                            @input="dropdownOpen = true; selectedProductId = ''"
                            @click.away="dropdownOpen = false"
                            placeholder="Isi disini"
                            autocomplete="off"
                            required
                            style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 20px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">

                        <!-- Dropdown Pilihan Barang -->
                        <div x-show="dropdownOpen" x-cloak
                             style="position: absolute; left: 0; right: 0; top: 100%; margin-top: 4px; background-color: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 16px; max-height: 180px; overflow-y: auto; z-index: 30; box-shadow: 0 8px 20px rgba(0,0,0,0.12);">
                            <template x-for="p in filteredProductOptions" :key="p.id">
                                <button type="button" @click="selectProduct(p)"
                                    style="width: 100%; text-align: left; padding: 9px 18px; font-size: 12.5px; color: #0C546C; background: transparent; border: none; border-bottom: 1px solid #F1F5F9; cursor: pointer; display: flex; justify-content: space-between;">
                                    <span style="font-weight: 600;" x-text="p.name"></span>
                                    <span style="font-size: 11px; color: #7C9AA6;" x-text="p.code"></span>
                                </button>
                            </template>
                            <template x-if="filteredProductOptions.length === 0">
                                <div style="padding: 10px 18px; font-size: 12px; color: #94A3B8;">Barang tidak ditemukan</div>
                            </template>
                        </div>
                    </div>

                    <!-- Input Supplier -->
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">
                            Supplier (pilih atau ketik baru)
                        </label>
                        <input type="text"
                            name="supplier_name"
                            list="supplier-options"
                            value="{{ old('supplier_name') }}"
                            placeholder="Isi disini"
                            autocomplete="off"
                            required
                            style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 20px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                        <datalist id="supplier-options">
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->name }}">
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <!-- KOLOM KANAN -->
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    @if(auth()->user()->isPemilik())
                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">
                                Harga modal per satuan
                            </label>
                            <input type="number"
                                class="no-spinner"
                                name="cost_price"
                                value="{{ old('cost_price') }}"
                                min="0"
                                placeholder="Isi disini"
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 20px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                        </div>
                    @endif

                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">
                            Jumlah
                        </label>
                        <input type="number"
                            class="no-spinner"
                            name="quantity"
                            value="{{ old('quantity') }}"
                            min="1"
                            placeholder="Isi disini"
                            required
                            style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 20px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                    </div>
                </div>
            </div>

            <!-- Tombol SIMPAN di Kanan Bawah Kartu Oranye -->
            <div style="margin-top: 18px; display: flex; justify-content: flex-end;">
                <button type="submit"
                    style="background-color: #EE5A08; color: #FFFFFF; padding: 10px 44px; border-radius: 12px; font-size: 13px; font-weight: 800; letter-spacing: 0.04em; border: none; cursor: pointer; box-shadow: 0 3px 8px rgba(238, 90, 8, 0.25);">
                    SIMPAN
                </button>
            </div>
        </form>
    </div>

    <!-- KARTU BAWAH: Daftar Barang Masuk (Persis Mockup) -->
    <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
        <!-- Header Teal Daftar Barang Masuk -->
        <div style="background-color: #499EB8; padding: 13px 28px; color: #FFFFFF; font-size: 15px; font-weight: 800;">
            Daftar Barang Masuk
        </div>

        <!-- Bar Filter, SORT, dan Search Pil Biru Muda -->
        <form method="GET" action="{{ route('barang-masuk') }}" id="bm-filter-form" style="border-bottom: 1px solid #E2EDF3; padding: 10px 24px;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
                <!-- Kiri: Tombol Corong Filter + SORT -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <button type="button" @click="filterOpen = !filterOpen" title="Filter Barang Masuk"
                        style="width: 28px; height: 28px; border-radius: 6px; background-color: #D2E9F6; border: none; color: #0C546C; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                    </button>

                    <div style="display: inline-flex; align-items: center; background-color: #D2E9F6; border-radius: 6px; padding: 5px 10px; gap: 5px; color: #0C546C; font-size: 11px; font-weight: 700;">
                        <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                        </svg>
                        <span>SORT:</span>
                        <select name="sort" onchange="document.getElementById('bm-filter-form').submit()"
                            style="background: transparent; border: none; outline: none; font-size: 11px; font-weight: 600; color: #0C546C; cursor: pointer;">
                            <option value="newest" {{ request('sort') !== 'oldest' ? 'selected' : '' }}>default</option>
                            <option value="oldest" {{ request('sort') === 'oldest' ? 'selected' : '' }}>terlama</option>
                        </select>
                    </div>
                </div>

                <!-- Kanan: Search Pil Biru Muda "Cari Riwayat" -->
                <div style="position: relative; width: 250px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Riwayat"
                        style="width: 100%; background-color: #D9EDF7; border: 1px solid #8CC4DC; border-radius: 9999px; padding: 6px 36px 6px 16px; font-size: 11.5px; color: #0C546C; outline: none; box-sizing: border-box;">
                    <button type="submit" title="Cari"
                        style="position: absolute; top: 0; bottom: 0; right: 12px; display: flex; align-items: center; background: transparent; border: none; color: #0C546C; cursor: pointer;">
                        <svg style="width: 14px; height: 14px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Panel Filter Lanjutan (Muncul saat ikon corong diklik) -->
            <div x-show="filterOpen" x-cloak x-transition
                style="margin-top: 12px; padding-top: 12px; border-top: 1px dashed #CBD5E1;">
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px;">
                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 11.5px; color: #0C546C; border: none; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 11.5px; color: #0C546C; border: none; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Supplier</label>
                        <select name="supplier_id"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 11.5px; color: #0C546C; border: none; outline: none;">
                            <option value="">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="margin-top: 12px; display: flex; align-items: center; gap: 8px;">
                    <button type="submit"
                        style="background-color: #0C546C; color: #FFFFFF; padding: 6px 16px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                        Terapkan
                    </button>
                    <a href="{{ route('barang-masuk') }}"
                        style="background-color: #F1F5F9; color: #475569; padding: 6px 14px; border-radius: 9999px; font-size: 11px; font-weight: 600; text-decoration: none;">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <!-- Tabel Daftar Barang Masuk -->
        <div class="bm-scroll" style="max-height: 240px; overflow-y: auto; padding: 6px 12px 12px 12px;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px;">
                <thead style="position: sticky; top: 0; background-color: #FFFFFF; z-index: 10;">
                    <tr style="color: #222222; font-weight: 800; font-size: 12.5px;">
                        <th style="padding: 10px 14px;">Tanggal</th>
                        <th style="padding: 10px 14px;">Waktu</th>
                        <th style="padding: 10px 14px;">Barang</th>
                        <th style="padding: 10px 14px; text-align: center;">Jumlah</th>
                        <th style="padding: 10px 14px;">Supplier</th>
                        @if(auth()->user()->isPemilik())
                            <th style="padding: 10px 14px; text-align: right;">Modal</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($stockIns as $item)
                        <tr style="color: #4A5568;">
                            <td style="padding: 6px 14px;">{{ $item->received_at->format('d/m/Y') }}</td>
                            <td style="padding: 6px 14px;">{{ $item->received_at->format('H:i') }}</td>
                            <td style="padding: 6px 14px;">{{ $item->product->name ?? '-' }}</td>
                            <td style="padding: 6px 14px; text-align: center;">
                                {{ $item->quantity }} {{ strtolower($item->product->unit->name ?? '') }}
                            </td>
                            <td style="padding: 6px 14px;">{{ $item->supplier->name ?? '-' }}</td>
                            @if(auth()->user()->isPemilik())
                                <td style="padding: 6px 14px; text-align: right;">
                                    @if($item->cost_price !== null)
                                        Rp {{ number_format($item->cost_price, 0, ',', '.') }}
                                    @else
                                        <button type="button"
                                            @click="openCostModal({{ $item->id }}, '{{ addslashes($item->product->name ?? '') }}')"
                                            style="background-color: #FBC47C; color: #5A3208; padding: 3px 12px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; border: none; cursor: pointer;">
                                            Lengkapi Harga Modal
                                        </button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isPemilik() ? 6 : 5 }}" style="padding: 36px 14px; text-align: center; color: #94A3B8;">
                                Belum ada catatan barang masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stockIns->hasPages())
            <div style="padding: 10px 24px; border-top: 1px solid #E2E8F0;">
                {{ $stockIns->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Lengkapi Harga Modal (Pemilik) -->
    @if(auth()->user()->isPemilik())
        <div x-show="modalCostOpen" x-cloak
             style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
                <div @click.away="modalCostOpen = false"
                     style="background-color: #CEE7F6; width: 100%; max-width: 420px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20); padding: 26px 30px; box-sizing: border-box;">
                    <h3 style="font-size: 18px; font-weight: 800; color: #0C546C; margin: 0 0 6px 0;">
                        Lengkapi Harga Modal
                    </h3>
                    <p style="font-size: 12.5px; color: #2B8AA9; margin: 0 0 18px 0;" x-text="modalCostProduct"></p>

                    <form :action="modalCostAction" method="POST">
                        @csrf
                        @method('PATCH')
                        <div style="margin-bottom: 22px;">
                            <label style="display: block; font-size: 12.5px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">
                                Harga modal per satuan (Rp)
                            </label>
                            <input type="number" class="no-spinner" name="cost_price" x-model="modalCostValue" min="0" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div style="display: flex; justify-content: center; gap: 12px;">
                            <button type="button" @click="modalCostOpen = false"
                                style="background-color: #FFFFFF; color: #A61C1C; border: 2px solid #A61C1C; padding: 8px 28px; border-radius: 9999px; font-size: 12px; font-weight: 800; cursor: pointer;">
                                BATAL
                            </button>
                            <button type="submit"
                                style="background-color: #0C546C; color: #FFFFFF; border: none; padding: 9px 30px; border-radius: 9999px; font-size: 12px; font-weight: 800; cursor: pointer;">
                                SIMPAN
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
