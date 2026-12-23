@extends('layouts.app')
@section('header_title', 'KASIR')

@section('content')
<style>
    /* Custom Scrollbar Teal sesuai Mockup */
    .kasir-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .kasir-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .kasir-scroll::-webkit-scrollbar-thumb {
        background-color: #35839C;
        border-radius: 9999px;
    }
    .kasir-cart-scroll::-webkit-scrollbar {
        width: 6px;
    }
    .kasir-cart-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .kasir-cart-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }

    /* Hilangkan panah default input number */
    .no-spinner::-webkit-inner-spin-button,
    .no-spinner::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .no-spinner {
        -moz-appearance: textfield;
    }

    /* Area Cetak Struk Thermal 80mm (Ukuran Kasir / Indomaret) */
    #receipt-print-area {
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
        #receipt-print-area, #receipt-print-area * {
            visibility: visible !important;
        }
        #receipt-print-area {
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
    products: @js($products),
    search: '',
    cart: [],
    paymentMethod: 'tunai',
    amountReceived: '',
    paymentConfirmed: false,
    errorMessage: '',
    errorTimer: null,
    submitting: false,
    successModalOpen: false,
    lastTransaction: null,

    get filteredProducts() {
        if (!this.search.trim()) return this.products;
        const q = this.search.toLowerCase();
        return this.products.filter(p =>
            p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q)
        );
    },

    get total() {
        return this.cart.reduce((sum, item) => sum + (item.selling_price * item.quantity), 0);
    },

    get changeAmount() {
        const paid = parseInt(this.amountReceived || 0, 10);
        return paid >= this.total ? paid - this.total : 0;
    },

    formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(num || 0);
    },

    formatRupiah(num) {
        return 'Rp ' + this.formatNumber(num);
    },

    formatRupiahDot(num) {
        return 'Rp. ' + this.formatNumber(num);
    },

    showError(msg) {
        this.errorMessage = msg;
        if (this.errorTimer) clearTimeout(this.errorTimer);
        this.errorTimer = setTimeout(() => {
            this.errorMessage = '';
        }, 4000);
    },

    addToCart(product) {
        if (product.stock <= 0) return;
        const existing = this.cart.find(c => c.product_id === product.id);
        if (existing) {
            if (existing.quantity >= product.stock) {
                this.showError('Stok ' + product.name + ' tidak cukup (sisa ' + product.stock + ')');
                return;
            }
            existing.quantity++;
        } else {
            this.cart.push({
                product_id: product.id,
                name: product.name,
                unit_name: product.unit_name,
                selling_price: product.selling_price,
                max_stock: product.stock,
                quantity: 1
            });
        }
    },

    incrementQty(index) {
        const item = this.cart[index];
        if (!item) return;
        if (item.quantity >= item.max_stock) {
            this.showError('Stok ' + item.name + ' tidak cukup (sisa ' + item.max_stock + ')');
            return;
        }
        item.quantity++;
    },

    decrementQty(index) {
        if (this.cart[index].quantity <= 1) {
            this.cart.splice(index, 1);
        } else {
            this.cart[index].quantity--;
        }
    },

    updateQtyInput(index, val) {
        const parsed = parseInt(val, 10);
        if (isNaN(parsed) || parsed <= 0) {
            this.cart.splice(index, 1);
            return;
        }
        if (parsed > this.cart[index].max_stock) {
            this.showError('Stok ' + this.cart[index].name + ' tidak cukup (sisa ' + this.cart[index].max_stock + ')');
            this.cart[index].quantity = this.cart[index].max_stock;
            return;
        }
        this.cart[index].quantity = parsed;
    },

    selectMethod(method) {
        this.paymentMethod = method;
        this.errorMessage = '';
    },

    async submitCheckout() {
        if (this.cart.length === 0) {
            this.showError('Keranjang Masih Kosong!');
            return;
        }

        if (this.paymentMethod === 'tunai') {
            const paid = parseInt(this.amountReceived || 0, 10);
            if (isNaN(paid) || paid < this.total) {
                this.showError('Uang Tunai Kurang!');
                return;
            }
        } else if (!this.paymentConfirmed) {
            this.showError('Konfirmasi Pembayaran Terlebih Dahulu!');
            return;
        }

        this.submitting = true;
        try {
            const response = await fetch('{{ route('kasir.store') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({
                    items: this.cart.map(c => ({ product_id: c.product_id, quantity: c.quantity })),
                    payment_method: this.paymentMethod,
                    amount_received: this.paymentMethod === 'tunai' ? parseInt(this.amountReceived || 0, 10) : null,
                    payment_confirmed: this.paymentConfirmed
                })
            });

            const data = await response.json();

            if (!response.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Gagal memproses transaksi.');
                this.showError(firstErr);
                return;
            }

            this.cart.forEach(c => {
                const prod = this.products.find(p => p.id === c.product_id);
                if (prod) prod.stock = Math.max(0, prod.stock - c.quantity);
            });

            this.lastTransaction = data.transaction;
            this.successModalOpen = true;
        } catch (e) {
            this.showError('Terjadi kesalahan jaringan. Silakan coba lagi.');
        } finally {
            this.submitting = false;
        }
    },

    resetAfterSuccess() {
        this.cart = [];
        this.amountReceived = '';
        this.paymentConfirmed = false;
        this.paymentMethod = 'tunai';
        this.successModalOpen = false;
    },

    printReceipt() {
        window.print();
    }
}" style="max-width: 1120px; margin: 0 auto;">

    <!-- Grid 2 Kolom Utama -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 32px; align-items: stretch;">

        <!-- PANEL KIRI: Daftar Barang -->
        <div style="background-color: #53A4BE; border-radius: 24px; padding: 20px; box-shadow: 0 4px 14px rgba(12, 84, 108, 0.10); display: flex; flex-direction: column; height: 470px;">
            <!-- Search Bar Putih -->
            <div style="position: relative; margin-bottom: 16px; flex-shrink: 0;">
                <input type="text" x-model="search" placeholder="Cari Barang"
                    style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 42px 10px 20px; font-size: 13px; color: #0C546C; outline: none; border: none; box-sizing: border-box;">
                <span style="position: absolute; top: 0; bottom: 0; right: 16px; display: flex; align-items: center; color: #555555; pointer-events: none;">
                    <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
            </div>

            <!-- List Kartu Barang -->
            <div class="kasir-scroll" style="flex: 1; overflow-y: auto; padding-right: 6px; display: flex; flex-direction: column; gap: 11px;">
                <template x-for="product in filteredProducts" :key="product.id">
                    <div style="background-color: #CFE8F5; border-radius: 16px; padding: 11px 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 2px 5px rgba(0,0,0,0.06); flex-shrink: 0;">
                        <div style="min-width: 0;">
                            <div style="font-weight: 700; color: #0C546C; font-size: 13.5px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="product.name"></div>
                            <div style="font-size: 10.5px; color: #4A8599; margin-top: 2px; display: flex; align-items: center; gap: 12px;">
                                <span><span x-text="formatRupiah(product.selling_price)"></span>/<span x-text="product.unit_name.toLowerCase()"></span></span>
                                <span>Stok <span x-text="product.stock"></span></span>
                            </div>
                        </div>

                        <button type="button"
                            @click="addToCart(product)"
                            :disabled="product.stock <= 0"
                            :style="product.stock <= 0
                                ? 'background-color: #CBD5E1; color: #64748B; cursor: not-allowed; padding: 5px 18px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; flex-shrink: 0;'
                                : 'background-color: #FBC47C; color: #5A3208; cursor: pointer; padding: 5px 18px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; flex-shrink: 0; box-shadow: 0 1px 3px rgba(0,0,0,0.08);'">
                            <span x-text="product.stock <= 0 ? 'Habis' : 'Tambah'"></span>
                        </button>
                    </div>
                </template>

                <template x-if="filteredProducts.length === 0">
                    <div style="text-align: center; color: #FFFFFF; font-size: 13px; padding: 40px 0;">
                        Barang tidak ditemukan.
                    </div>
                </template>
            </div>
        </div>

        <!-- PANEL KANAN: Keranjang & Pembayaran -->
        <div style="background-color: #FFFFFF; border-radius: 24px; box-shadow: 0 4px 14px rgba(12, 84, 108, 0.10); overflow: hidden; display: flex; flex-direction: column; height: 470px;">
            <!-- Header Teal Keranjang -->
            <div style="background-color: #499EB8; padding: 14px 24px; color: #FFFFFF; font-size: 18px; font-weight: 800; flex-shrink: 0;">
                Keranjang
            </div>

            <!-- Daftar Item di Keranjang -->
            <div class="kasir-cart-scroll" style="flex: 1; overflow-y: auto; padding: 16px 20px; display: flex; flex-direction: column; gap: 10px;">
                <template x-for="(item, idx) in cart" :key="item.product_id">
                    <div style="background-color: #53A4BE; color: #FFFFFF; border-radius: 14px; padding: 9px 18px; display: flex; align-items: center; justify-content: space-between; gap: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.06); flex-shrink: 0;">
                        <!-- Nama Barang -->
                        <div style="flex: 1; min-width: 0; font-weight: 700; font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" x-text="item.name"></div>

                        <!-- Kontrol Minus - Qty - Plus -->
                        <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
                            <button type="button" @click="decrementQty(idx)"
                                style="width: 21px; height: 21px; border-radius: 9999px; background-color: #EE6315; color: #FFFFFF; font-weight: 800; font-size: 13px; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; line-height: 1;">
                                −
                            </button>
                            <input type="number" class="no-spinner" :value="item.quantity" @change="updateQtyInput(idx, $event.target.value)" min="1" :max="item.max_stock"
                                style="width: 34px; height: 21px; text-align: center; background-color: #FFFFFF; color: #5A3208; font-weight: 800; font-size: 11.5px; border-radius: 9999px; border: none; outline: none;">
                            <button type="button" @click="incrementQty(idx)"
                                style="width: 21px; height: 21px; border-radius: 9999px; background-color: #EE6315; color: #FFFFFF; font-weight: 800; font-size: 13px; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; line-height: 1;">
                                +
                            </button>
                        </div>

                        <!-- Subtotal Item -->
                        <div style="width: 82px; text-align: right; font-weight: 700; font-size: 12.5px; flex-shrink: 0;" x-text="formatRupiah(item.selling_price * item.quantity)"></div>
                    </div>
                </template>

                <template x-if="cart.length === 0">
                    <div style="height: 100%; display: flex; align-items: center; justify-content: center; color: #94A3B8; font-size: 12.5px;">
                        Keranjang masih kosong
                    </div>
                </template>
            </div>

            <!-- Bagian Bawah Pembayaran -->
            <div style="border-top: 1px solid #96C8D8; padding: 14px 24px 18px 24px; background-color: #FFFFFF; flex-shrink: 0;">

                <!-- KONDISI 1: METODE TUNAI -->
                <template x-if="paymentMethod === 'tunai'">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px;">
                            <!-- Kiri: Input Uang Diterima & Kembalian -->
                            <div style="flex: 1; max-width: 195px; display: flex; flex-direction: column; gap: 8px;">
                                <div>
                                    <label style="display: block; font-size: 11px; font-weight: 700; color: #222222; margin-bottom: 4px;">Uang Diterima</label>
                                    <input type="number" class="no-spinner" x-model="amountReceived" min="0" placeholder=""
                                        style="width: 100%; height: 32px; background-color: #E5F2F8; border-radius: 9999px; padding: 0 14px; font-size: 12.5px; font-weight: 700; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                                </div>
                                <div>
                                    <label style="display: block; font-size: 11px; font-weight: 700; color: #222222; margin-bottom: 4px;">Kembalian</label>
                                    <div style="width: 100%; height: 32px; background-color: #E5F2F8; border-radius: 9999px; padding: 0 14px; font-size: 12.5px; font-weight: 700; color: #0C546C; display: flex; align-items: center; box-sizing: border-box;"
                                         x-text="amountReceived !== '' ? formatRupiah(changeAmount) : ''"></div>
                                </div>
                            </div>

                            <!-- Kanan: TOTAL, Pilihan Metode, Tombol SELESAI -->
                            <div style="display: flex; flex-direction: column; align-items: flex-end; justify-content: space-between; gap: 10px;">
                                <div style="display: flex; align-items: baseline; gap: 16px;">
                                    <span style="font-size: 14px; font-weight: 800; color: #111111;">TOTAL</span>
                                    <span style="font-size: 16px; font-weight: 800; color: #111111;" x-text="formatRupiahDot(total)"></span>
                                </div>

                                <!-- 3 Pill Metode Pembayaran -->
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <button type="button" @click="selectMethod('transfer')"
                                        style="background-color: #DCEEF8; color: #0C546C; padding: 5px 14px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                                        Transfer
                                    </button>
                                    <button type="button" @click="selectMethod('tunai')"
                                        style="background-color: #0C546C; color: #FFFFFF; padding: 5px 16px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                                        Tunai
                                    </button>
                                    <button type="button" @click="selectMethod('qris')"
                                        style="background-color: #DCEEF8; color: #0C546C; padding: 5px 15px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                                        QRIS
                                    </button>
                                </div>

                                <!-- Tombol SELESAI -->
                                <button type="button" @click="submitCheckout()" :disabled="submitting"
                                    style="margin-top: 4px; background-color: #EE5A08; color: #FFFFFF; padding: 9px 34px; border-radius: 12px; font-size: 12.5px; font-weight: 800; letter-spacing: 0.04em; border: none; cursor: pointer; box-shadow: 0 3px 8px rgba(238, 90, 8, 0.25);">
                                    <span x-text="submitting ? 'MEMPROSES...' : 'SELESAI'"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- KONDISI 2: METODE TRANSFER / QRIS -->
                <template x-if="paymentMethod !== 'tunai'">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <!-- Baris TOTAL (Rata Kanan) -->
                        <div style="display: flex; justify-content: flex-end; align-items: baseline; gap: 18px;">
                            <span style="font-size: 14px; font-weight: 800; color: #111111;">TOTAL</span>
                            <span style="font-size: 16px; font-weight: 800; color: #111111;" x-text="formatRupiahDot(total)"></span>
                        </div>

                        <!-- 3 Pill Metode Pembayaran (Rata Kanan) -->
                        <div style="display: flex; justify-content: flex-end; align-items: center; gap: 6px;">
                            <button type="button" @click="selectMethod('transfer')"
                                :style="paymentMethod === 'transfer'
                                    ? 'background-color: #0C546C; color: #FFFFFF; padding: 5px 14px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;'
                                    : 'background-color: #DCEEF8; color: #0C546C; padding: 5px 14px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;'">
                                Transfer
                            </button>
                            <button type="button" @click="selectMethod('tunai')"
                                style="background-color: #DCEEF8; color: #0C546C; padding: 5px 16px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                                Tunai
                            </button>
                            <button type="button" @click="selectMethod('qris')"
                                :style="paymentMethod === 'qris'
                                    ? 'background-color: #0C546C; color: #FFFFFF; padding: 5px 15px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;'
                                    : 'background-color: #DCEEF8; color: #0C546C; padding: 5px 15px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;'">
                                QRIS
                            </button>
                        </div>

                        <!-- Checkbox Konfirmasi Pembayaran -->
                        <label style="display: flex; align-items: center; gap: 8px; font-size: 10.5px; color: #444444; cursor: pointer; margin-top: 2px;">
                            <input type="checkbox" x-model="paymentConfirmed" style="width: 14px; height: 14px; accent-color: #0C546C; cursor: pointer;">
                            <span>Pembayaran sudah diterima (cek aplikasi merchant atau bank)</span>
                        </label>

                        <!-- Tombol SELESAI (Rata Kanan) -->
                        <div style="display: flex; justify-content: flex-end;">
                            <button type="button" @click="submitCheckout()" :disabled="submitting"
                                style="background-color: #EE5A08; color: #FFFFFF; padding: 9px 34px; border-radius: 12px; font-size: 12.5px; font-weight: 800; letter-spacing: 0.04em; border: none; cursor: pointer; box-shadow: 0 3px 8px rgba(238, 90, 8, 0.25);">
                                <span x-text="submitting ? 'MEMPROSES...' : 'SELESAI'"></span>
                            </button>
                        </div>
                    </div>
                </template>

            </div>
        </div>
    </div>

    <!-- Pil Error Merah Muda Berbingkai Putus-putus -->
    <div x-show="errorMessage !== ''" x-cloak x-transition
         style="margin: 24px auto 0 auto; width: fit-content; min-width: 320px; max-width: 90%; background-color: #FDEAEA; border: 2px dashed #A61C1C; color: #A61C1C; font-weight: 700; font-size: 13px; padding: 10px 44px; border-radius: 9999px; text-align: center;">
        <span x-text="errorMessage"></span>
    </div>

    <!-- Modal Hijau Transaksi Berhasil! (Terkunci di Tengah Layar) -->
    <div x-show="successModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div style="background-color: #D4E8B4; width: 100%; max-width: 480px; border-radius: 26px; padding: 48px 36px; text-align: center; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.18);">
                <h3 style="font-size: 28px; font-weight: 800; color: #3B5218; margin: 0 0 24px 0;">
                    Transaksi Berhasil!
                </h3>
                <div style="display: flex; justify-content: center; align-items: center; gap: 12px;">
                    <button type="button" @click="printReceipt()"
                        style="background-color: #FFFFFF; color: #4B6423; border: 2px solid #4B6423; padding: 9px 24px; border-radius: 9999px; font-size: 13px; font-weight: 700; cursor: pointer;">
                        Cetak Struk
                    </button>
                    <button type="button" @click="resetAfterSuccess()"
                        style="background-color: #4B6423; color: #FFFFFF; border: none; padding: 10px 36px; border-radius: 9999px; font-size: 13px; font-weight: 700; cursor: pointer;">
                        Kembali
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Area Struk Thermal 58/80mm -->
    <div id="receipt-print-area">
        <template x-if="lastTransaction">
            <div>
                <div style="text-align:center; font-weight:bold; font-size:14px;">TOKO BAHAN KUE JATI JAJAR</div>
                <div style="text-align:center; font-size:11px; margin-bottom:8px;">Struk Pembelian</div>
                <div style="border-top:1px dashed #000; padding-top:4px; font-size:11px;">
                    <div>No: <span x-text="lastTransaction.transaction_number"></span></div>
                    <div>Waktu: <span x-text="lastTransaction.transacted_at"></span></div>
                    <div>Kasir: <span x-text="lastTransaction.cashier"></span></div>
                    <div>Metode: <span x-text="lastTransaction.payment_method"></span></div>
                </div>
                <div style="border-top:1px dashed #000; border-bottom:1px dashed #000; margin:6px 0; padding:6px 0;">
                    <template x-for="(it, i) in lastTransaction.items" :key="i">
                        <div style="margin-bottom:4px;">
                            <div style="font-weight:bold;" x-text="it.product_name"></div>
                            <div style="display:flex; justify-content:space-between;">
                                <span x-text="it.quantity + ' x ' + formatRupiah(it.selling_price)"></span>
                                <span x-text="formatRupiah(it.subtotal)"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div style="display:flex; justify-content:space-between; font-weight:bold; font-size:13px;">
                    <span>TOTAL</span>
                    <span x-text="formatRupiah(lastTransaction.total)"></span>
                </div>
                <template x-if="lastTransaction.amount_received !== null">
                    <div style="margin-top:4px; font-size:11px;">
                        <div style="display:flex; justify-content:space-between;">
                            <span>Tunai</span>
                            <span x-text="formatRupiah(lastTransaction.amount_received)"></span>
                        </div>
                        <div style="display:flex; justify-content:space-between;">
                            <span>Kembalian</span>
                            <span x-text="formatRupiah(lastTransaction.change_amount)"></span>
                        </div>
                    </div>
                </template>
                <div style="text-align:center; margin-top:10px; font-size:11px;">Terima kasih telah berbelanja!</div>
            </div>
        </template>
    </div>
</div>
@endsection
