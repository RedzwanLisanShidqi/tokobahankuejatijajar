@extends('layouts.app')
@section('header_title', 'DATA BARANG')

@section('content')
<style>
    /* Custom Scrollbar Teal sesuai Mockup */
    .barang-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .barang-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .barang-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }
    .modal-form-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .modal-form-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .modal-form-scroll::-webkit-scrollbar-thumb {
        background-color: #0C546C;
        border-radius: 9999px;
    }
</style>

<div x-data="{
    filterOpen: {{ request()->hasAny(['category_id', 'stock_condition']) && (request('category_id') || request('stock_condition')) ? 'true' : 'false' }},
    formModalOpen: false,
    isEdit: false,
    formAction: '{{ route('barang.store') }}',
    formData: {
        id: null,
        code: '',
        name: '',
        category_name: '',
        unit_id: '',
        selling_price: '',
        cost_price: '',
        min_stock: 5,
        is_active: '1'
    },
    historyModalOpen: false,
    historyProductName: '',
    historyLogs: [],
    loadingHistory: false,
    emptyHistoryMessage: '',
    emptyHistoryTimer: null,
    deleteModalOpen: false,
    deleteAction: '',
    deleteProductName: '',

    showEmptyHistoryAlert(msg) {
        this.emptyHistoryMessage = msg;
        if (this.emptyHistoryTimer) clearTimeout(this.emptyHistoryTimer);
        this.emptyHistoryTimer = setTimeout(() => {
            this.emptyHistoryMessage = '';
        }, 4000);
    },

    openCreateModal() {
        this.isEdit = false;
        this.formAction = '{{ route('barang.store') }}';
        this.formData = {
            id: null,
            code: '',
            name: '',
            category_name: '',
            unit_id: '{{ $units->first()->id ?? '' }}',
            selling_price: '',
            cost_price: '',
            min_stock: 5,
            is_active: '1'
        };
        this.formModalOpen = true;
    },

    openEditModal(product) {
        this.isEdit = true;
        this.formAction = '/barang/' + product.id;
        this.formData = {
            id: product.id,
            code: product.code,
            name: product.name,
            category_name: product.category_name,
            unit_id: product.unit_id,
            selling_price: product.selling_price,
            cost_price: product.cost_price ?? '',
            min_stock: product.min_stock,
            is_active: product.is_active ? '1' : '0'
        };
        this.formModalOpen = true;
    },

    async openHistoryModal(productId, productName) {
        this.historyProductName = productName;
        this.historyLogs = [];
        this.loadingHistory = true;
        try {
            const res = await fetch('/barang/' + productId + '/riwayat-stok', {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                this.historyLogs = data.movements || [];
                if (this.historyLogs.length === 0) {
                    this.showEmptyHistoryAlert('Belum ada aktivitas stok');
                } else {
                    this.historyModalOpen = true;
                }
            }
        } finally {
            this.loadingHistory = false;
        }
    },

    openDeleteModal(productId, productName) {
        this.deleteAction = '/barang/' + productId;
        this.deleteProductName = productName;
        this.deleteModalOpen = true;
    }
}" style="max-width: 1120px; margin: 0 auto;">

    <!-- Notifikasi Sukses / Error Validasi Form -->
    @if (session('success'))
        <div style="margin-bottom: 14px; background-color: #D4E8B4; border: 1.5px solid #4B6423; color: #3B5218; padding: 10px 20px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; text-align: center;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="margin-bottom: 14px; background-color: #FDEAEA; border: 2px dashed #A61C1C; color: #A61C1C; padding: 10px 20px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; text-align: center;">
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Bar Atas: Search Pill, Jumlah Barang, Tombol TAMBAH BARANG & SORT -->
    <form method="GET" action="{{ route('barang') }}" id="barang-filter-form">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px;">
            <!-- Kiri: Search Input + Jumlah Item -->
            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                <div style="position: relative; width: 270px;">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari Barang"
                        style="width: 100%; background-color: #FFFFFF; border: 1.5px solid #5AA8BE; border-radius: 9999px; padding: 7px 38px 7px 16px; font-size: 12px; color: #0C546C; outline: none; box-sizing: border-box;">
                    <button type="submit" title="Cari"
                        style="position: absolute; top: 0; bottom: 0; right: 12px; display: flex; align-items: center; background: transparent; border: none; color: #0C546C; cursor: pointer;">
                        <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>

                <span style="font-size: 11.5px; color: #7C9AA6; font-weight: 500;">
                    {{ $products->total() }} Barang
                </span>
            </div>

            <!-- Kanan: Tombol TAMBAH BARANG (Pemilik) + SORT -->
            <div style="display: flex; align-items: center; gap: 10px;">
                @if(auth()->user()->isPemilik())
                    <button type="button" @click="openCreateModal()"
                        style="background-color: #CBE3B3; color: #3B5218; padding: 7px 18px; border-radius: 8px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; border: none; cursor: pointer; letter-spacing: 0.02em;">
                        TAMBAH BARANG
                    </button>
                @endif

                <div style="position: relative; display: inline-flex; align-items: center; background-color: #D2E9F6; border-radius: 8px; padding: 6px 12px; gap: 6px; color: #0C546C; font-size: 11.5px; font-weight: 700;">
                    <svg style="width: 14px; height: 14px; flex-shrink: 0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                    </svg>
                    <span>SORT:</span>
                    <select name="sort" onchange="document.getElementById('barang-filter-form').submit()"
                        style="background: transparent; border: none; outline: none; font-size: 11.5px; font-weight: 600; color: #0C546C; cursor: pointer; padding-right: 4px;">
                        <option value="default" {{ !request('sort') || request('sort') === 'default' ? 'selected' : '' }}>default</option>
                        <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>nama A-Z</option>
                        <option value="stock_asc" {{ request('sort') === 'stock_asc' ? 'selected' : '' }}>stok sedikit</option>
                        <option value="stock_desc" {{ request('sort') === 'stock_desc' ? 'selected' : '' }}>stok banyak</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Baris Kedua: Tombol Corong Filter -->
        <div style="margin-bottom: 12px;">
            <button type="button" @click="filterOpen = !filterOpen" title="Filter Data Barang"
                style="width: 30px; height: 30px; border-radius: 7px; background-color: #D2E9F6; border: none; color: #0C546C; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
            </button>

            <!-- Panel Filter Kategori & Kondisi Stok -->
            <div x-show="filterOpen" x-cloak x-transition
                style="margin-top: 10px; background-color: #FFFFFF; border: 1px solid #C6E2EE; border-radius: 18px; padding: 14px 18px; box-shadow: 0 3px 10px rgba(12,84,108,0.06);">
                <div style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px;">
                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Kategori</label>
                        <select name="category_id"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                            <option value="">Semua Kategori</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 10.5px; font-weight: 700; color: #0C546C; margin-bottom: 4px;">Kondisi Stok</label>
                        <select name="stock_condition"
                            style="background-color: #E5F2F8; border-radius: 9999px; padding: 6px 14px; font-size: 12px; color: #0C546C; border: none; outline: none;">
                            <option value="">Semua Kondisi</option>
                            <option value="aman" {{ request('stock_condition') === 'aman' ? 'selected' : '' }}>Aktif / Aman</option>
                            <option value="menipis" {{ request('stock_condition') === 'menipis' ? 'selected' : '' }}>Hampir Habis</option>
                            <option value="habis" {{ request('stock_condition') === 'habis' ? 'selected' : '' }}>Habis (0)</option>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 12px; display: flex; align-items: center; gap: 8px;">
                    <button type="submit"
                        style="background-color: #0C546C; color: #FFFFFF; padding: 7px 18px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; border: none; cursor: pointer;">
                        Terapkan
                    </button>
                    <a href="{{ route('barang') }}"
                        style="background-color: #F1F5F9; color: #475569; padding: 7px 16px; border-radius: 9999px; font-size: 11.5px; font-weight: 600; text-decoration: none;">
                        Reset
                    </a>
                </div>
            </div>
        </div>
    </form>

    <!-- Kontainer Tabel Data Barang (Persis Mockup) -->
    <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
        <div class="barang-scroll" style="height: 410px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr style="background-color: #499EB8; color: #FFFFFF; font-weight: 700;">
                        <th style="padding: 13px 14px 13px 28px;">Kode</th>
                        <th style="padding: 13px 14px;">Nama</th>
                        <th style="padding: 13px 14px;">Kategori</th>
                        <th style="padding: 13px 14px;">Satuan</th>
                        <th style="padding: 13px 14px;">Harga Jual</th>
                        <th style="padding: 13px 14px;">Stok</th>
                        <th style="padding: 13px 14px;">Status</th>
                        @if(auth()->user()->isPemilik())
                            <th style="padding: 13px 28px 13px 14px; width: 215px;"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $idx => $product)
                        <tr style="background-color: {{ $idx % 2 === 0 ? '#FFFFFF' : '#FAF2DE' }};">
                            <td style="padding: 11px 14px 11px 28px; font-weight: 500; color: #2B8AA9;">
                                {{ $product->code }}
                            </td>
                            <td style="padding: 11px 14px; font-weight: 500; color: #2B8AA9;">
                                {{ $product->name }}
                            </td>
                            <td style="padding: 11px 14px; color: #2B8AA9;">
                                {{ $product->category->name ?? '-' }}
                            </td>
                            <td style="padding: 11px 14px; color: #2B8AA9;">
                                {{ $product->unit->name ?? '-' }}
                            </td>
                            <td style="padding: 11px 14px; color: #2B8AA9;">
                                Rp {{ number_format($product->selling_price, 0, ',', '.') }}
                            </td>
                            <td style="padding: 11px 14px; color: #2B8AA9;">
                                {{ $product->stock }}
                            </td>
                            <td style="padding: 11px 14px; color: #2B8AA9;">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </td>
                            @if(auth()->user()->isPemilik())
                                <td style="padding: 11px 28px 11px 14px; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <button type="button"
                                            @click="openEditModal({{ json_encode([
                                                'id' => $product->id,
                                                'code' => $product->code,
                                                'name' => $product->name,
                                                'category_name' => $product->category->name ?? '',
                                                'unit_id' => $product->unit_id,
                                                'selling_price' => (int) $product->selling_price,
                                                'cost_price' => $product->cost_price !== null ? (int) $product->cost_price : '',
                                                'min_stock' => $product->min_stock,
                                                'is_active' => (bool) $product->is_active
                                            ]) }})"
                                            style="background-color: #F49342; color: #FFFFFF; padding: 4px 13px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; border: none; cursor: pointer;">
                                            Ubah
                                        </button>
                                        <button type="button"
                                            @click="openHistoryModal({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                            style="background-color: #F8C46D; color: #663604; padding: 4px 13px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; border: none; cursor: pointer;">
                                            Riwayat
                                        </button>
                                        <button type="button"
                                            @click="openDeleteModal({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                            style="background-color: #C9302C; color: #FFFFFF; padding: 4px 13px; border-radius: 9999px; font-size: 10.5px; font-weight: 700; border: none; cursor: pointer;">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isPemilik() ? 8 : 7 }}" style="padding: 60px 16px; text-align: center; color: #94A3B8;">
                                Belum ada data barang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div style="padding: 10px 24px; background-color: #FFFFFF; border-top: 1px solid #E2E8F0;">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    <!-- Pil Error Merah Muda Putus-putus ("Belum ada aktivitas stok") -->
    <div x-show="emptyHistoryMessage !== ''" x-cloak x-transition
         style="margin: 22px auto 0 auto; width: fit-content; min-width: 320px; max-width: 90%; background-color: #FDEAEA; border: 2px dashed #A61C1C; color: #A61C1C; font-weight: 700; font-size: 13px; padding: 10px 48px; border-radius: 9999px; text-align: center;">
        <span x-text="emptyHistoryMessage"></span>
    </div>

    @if(auth()->user()->isPemilik())
        <!-- MODAL TAMBAH / UBAH BARANG (Persis Mockup Biru Muda #CEE7F6) -->
        <div x-show="formModalOpen" x-cloak
             style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
                <div @click.away="formModalOpen = false"
                     style="background-color: #CEE7F6; width: 100%; max-width: 530px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20); padding: 28px 32px; box-sizing: border-box;">

                    <h3 style="font-size: 21px; font-weight: 800; color: #0C546C; margin: 0 0 18px 0;"
                        x-text="isEdit ? 'Ubah Barang' : 'Tambah Barang'"></h3>

                    <form :action="formAction" method="POST">
                        @csrf
                        <template x-if="isEdit">
                            <input type="hidden" name="_method" value="PUT">
                        </template>

                        <!-- Area Form Scrollable -->
                        <div class="modal-form-scroll" style="max-height: 330px; overflow-y: auto; padding-right: 14px; display: flex; flex-direction: column; gap: 14px;">
                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Kode Barang</label>
                                <input type="text" name="code" x-model="formData.code" placeholder="Isi disini" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Nama Barang</label>
                                <input type="text" name="name" x-model="formData.name" placeholder="Isi disini" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Kategori (Ketik untuk kategori baru)</label>
                                <input type="text" name="category_name" list="category-options" x-model="formData.category_name" placeholder="Isi disini" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                                <datalist id="category-options">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->name }}">
                                    @endforeach
                                </datalist>
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Satuan</label>
                                <select name="unit_id" x-model="formData.unit_id" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box; cursor: pointer;">
                                    <option value="" disabled>Isi disini</option>
                                    @foreach($units as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Harga Jual (Rp)</label>
                                <input type="number" name="selling_price" x-model="formData.selling_price" min="0" placeholder="Isi disini" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Harga Modal (Rp - Opsional)</label>
                                <input type="number" name="cost_price" x-model="formData.cost_price" min="0" placeholder="Isi disini"
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Batas Stok Minimum</label>
                                <input type="number" name="min_stock" x-model="formData.min_stock" min="0" placeholder="5" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                            </div>

                            <div>
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Status</label>
                                <select name="is_active" x-model="formData.is_active" required
                                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box; cursor: pointer;">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>

                        <!-- Tombol BATAL & SIMPAN di Bawah Tengah -->
                        <div style="margin-top: 24px; display: flex; justify-content: center; align-items: center; gap: 14px;">
                            <button type="button" @click="formModalOpen = false"
                                style="background-color: #FFFFFF; color: #A61C1C; border: 2px solid #A61C1C; padding: 8px 34px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                                BATAL
                            </button>
                            <button type="submit"
                                style="background-color: #0C546C; color: #FFFFFF; border: none; padding: 10px 34px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                                SIMPAN
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL RIWAYAT STOK (Persis Mockup Data Barang Riwayat_SuperAdmin.jpg) -->
        <div x-show="historyModalOpen" x-cloak
             style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
                <div @click.away="historyModalOpen = false"
                     style="background-color: #FFFFFF; width: 100%; max-width: 780px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.22); overflow: hidden; display: flex; flex-direction: column;">

                    <!-- Area Tabel Riwayat Stok -->
                    <div class="barang-scroll" style="max-height: 360px; overflow-y: auto;">
                        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px;">
                            <thead style="position: sticky; top: 0; z-index: 10;">
                                <tr style="background-color: #499EB8; color: #FFFFFF; font-weight: 700; font-size: 15px;">
                                    <th style="padding: 16px 20px 16px 40px;">Waktu</th>
                                    <th style="padding: 16px 20px;">Jenis</th>
                                    <th style="padding: 16px 20px;">Jumlah</th>
                                    <th style="padding: 16px 20px;">Sebelum</th>
                                    <th style="padding: 16px 40px 16px 20px;">Sesudah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(log, idx) in historyLogs" :key="idx">
                                    <tr :style="idx % 2 === 0 ? 'background-color: #FFFFFF;' : 'background-color: #FAF2DE;'">
                                        <td style="padding: 12px 20px 12px 40px; color: #2B8AA9; font-weight: 500;" x-text="log.time_only || log.waktu || log.created_at"></td>
                                        <td style="padding: 12px 20px; color: #2B8AA9;" x-text="log.type || log.jenis"></td>
                                        <td style="padding: 12px 20px; color: #2B8AA9;" x-text="log.quantity_change ?? log.jumlah"></td>
                                        <td style="padding: 12px 20px; color: #2B8AA9;" x-text="log.stock_before"></td>
                                        <td style="padding: 12px 40px 12px 20px; color: #2B8AA9;" x-text="log.stock_after"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer Modal dengan Tombol Kembali di Kanan Bawah -->
                    <div style="padding: 18px 40px 24px 40px; display: flex; justify-content: flex-end; background-color: #FFFFFF;">
                        <button type="button" @click="historyModalOpen = false"
                            style="background-color: #499EB8; color: #FFFFFF; border: none; padding: 10px 34px; border-radius: 9999px; font-size: 13px; font-weight: 700; cursor: pointer;">
                            Kembali
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS BARANG -->
        <div x-show="deleteModalOpen" x-cloak
             style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
                <div @click.away="deleteModalOpen = false"
                     style="background-color: #FDEAEA; border: 2px solid #F5C2C2; width: 100%; max-width: 390px; border-radius: 24px; padding: 26px 28px; text-align: center; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.18);">
                    <p style="color: #A61C1C; font-weight: 700; font-size: 14.5px; margin: 0 0 22px 0; line-height: 1.5;">
                        Apakah anda yakin menghapus barang <span x-text="deleteProductName"></span>?
                    </p>
                    <form :action="deleteAction" method="POST" style="display: flex; justify-content: center; gap: 12px;">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="deleteModalOpen = false"
                            style="border: 2px solid #A61C1C; color: #A61C1C; background-color: #FFFFFF; padding: 7px 26px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; cursor: pointer;">
                            Batal
                        </button>
                        <button type="submit"
                            style="background-color: #A61C1C; color: #FFFFFF; border: none; padding: 8px 28px; border-radius: 9999px; font-size: 12.5px; font-weight: 700; cursor: pointer;">
                            Ya, Hapus
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
