@extends('layouts.app')
@section('header_title', 'TUTUP KAS')

@section('content')
@php
    $sysTunai = (int) ($systemTunai ?? $expectedTunai ?? ($systemTotals['tunai'] ?? 0));
    $sysQris = (int) ($systemQris ?? $expectedQris ?? ($systemTotals['qris'] ?? 0));
    $sysTransfer = (int) ($systemTransfer ?? $expectedTransfer ?? ($systemTotals['transfer'] ?? 0));
    $riwayatTutupKas = $closings ?? $cashClosings ?? $reports ?? collect();
@endphp

<style>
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
    systemTunai: {{ $sysTunai }},
    systemQris: {{ $sysQris }},
    systemTransfer: {{ $sysTransfer }},
    actualTunai: '{{ old('actual.tunai', '') }}',
    actualQris: '{{ old('actual.qris', '') }}',
    actualTransfer: '{{ old('actual.transfer', '') }}',

    formatRupiah(num) {
        const val = Number(num) || 0;
        const prefix = val < 0 ? '-Rp ' : 'Rp ';
        return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(val));
    },

    formatRupiahNoSpace(num) {
        const val = Number(num) || 0;
        const prefix = val < 0 ? '-Rp' : 'Rp';
        return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(val));
    },

    get diffTunai() {
        if (this.actualTunai === '' || this.actualTunai === null) return 0;
        return parseInt(this.actualTunai, 10) - this.systemTunai;
    },

    get diffQris() {
        if (this.actualQris === '' || this.actualQris === null) return 0;
        return parseInt(this.actualQris, 10) - this.systemQris;
    },

    get diffTransfer() {
        if (this.actualTransfer === '' || this.actualTransfer === null) return 0;
        return parseInt(this.actualTransfer, 10) - this.systemTransfer;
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

    <!-- KARTU UTAMA: Form Tutup Kas -->
    <div style="background-color: #FCD59C; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); overflow: hidden;">
        <form action="{{ route('tutup-kas.store') }}" method="POST">
            @csrf

            <!-- Header Oranye Tua -->
            <div style="background-color: #FA9739; padding: 15px 36px; display: grid; grid-template-columns: 1fr 1.6fr 2.2fr 1fr; align-items: center; gap: 12px; color: #FFFFFF; font-size: 14px; font-weight: 800;">
                <div>Metode</div>
                <div>Jumlah Sistem</div>
                <div>Jumlah Aktual</div>
                <div style="text-align: left;">Selisih</div>
            </div>

            <!-- Isi Form -->
            <div style="padding: 20px 36px 26px 36px;">
                <!-- 3 Baris Metode Pembayaran -->
                <div style="display: flex; flex-direction: column; gap: 13px;">
                    <!-- Baris 1: Tunai -->
                    <div style="display: grid; grid-template-columns: 1fr 1.6fr 2.2fr 1fr; align-items: center; gap: 12px; font-size: 12.5px; color: #663604;">
                        <div style="font-weight: 500;">Tunai</div>
                        <div style="font-weight: 500;" x-text="formatRupiah(systemTunai)">Rp {{ number_format($sysTunai, 0, ',', '.') }}</div>
                        <div>
                            <input type="number" class="no-spinner" name="actual[tunai]" x-model="actualTunai" min="0" placeholder="Tulis Jumlah Aktual" required
                                style="width: 100%; max-width: 240px; background-color: #FFFDF8; border-radius: 9999px; padding: 7px 18px; font-size: 11.5px; color: #663604; border: none; outline: none; box-sizing: border-box;">
                        </div>
                        <div style="font-weight: 500;" x-text="actualTunai !== '' ? formatRupiah(diffTunai) : formatRupiah(0)">Rp 0</div>
                    </div>

                    <!-- Baris 2: QRIS -->
                    <div style="display: grid; grid-template-columns: 1fr 1.6fr 2.2fr 1fr; align-items: center; gap: 12px; font-size: 12.5px; color: #663604;">
                        <div style="font-weight: 500;">QRIS</div>
                        <div style="font-weight: 500;" x-text="formatRupiah(systemQris)">Rp {{ number_format($sysQris, 0, ',', '.') }}</div>
                        <div>
                            <input type="number" class="no-spinner" name="actual[qris]" x-model="actualQris" min="0" placeholder="Tulis Jumlah Aktual" required
                                style="width: 100%; max-width: 240px; background-color: #FFFDF8; border-radius: 9999px; padding: 7px 18px; font-size: 11.5px; color: #663604; border: none; outline: none; box-sizing: border-box;">
                        </div>
                        <div style="font-weight: 500;" x-text="actualQris !== '' ? formatRupiah(diffQris) : formatRupiah(0)">Rp 0</div>
                    </div>

                    <!-- Baris 3: Transfer -->
                    <div style="display: grid; grid-template-columns: 1fr 1.6fr 2.2fr 1fr; align-items: center; gap: 12px; font-size: 12.5px; color: #663604;">
                        <div style="font-weight: 500;">Transfer</div>
                        <div style="font-weight: 500;" x-text="formatRupiah(systemTransfer)">Rp {{ number_format($sysTransfer, 0, ',', '.') }}</div>
                        <div>
                            <input type="number" class="no-spinner" name="actual[transfer]" x-model="actualTransfer" min="0" placeholder="Tulis Jumlah Aktual" required
                                style="width: 100%; max-width: 240px; background-color: #FFFDF8; border-radius: 9999px; padding: 7px 18px; font-size: 11.5px; color: #663604; border: none; outline: none; box-sizing: border-box;">
                        </div>
                        <div style="font-weight: 500;" x-text="actualTransfer !== '' ? formatRupiah(diffTransfer) : formatRupiah(0)">Rp 0</div>
                    </div>
                </div>

                <!-- Area Catatan -->
                <div style="margin-top: 22px;">
                    <label style="display: block; font-size: 13.5px; font-weight: 700; color: #3B2004; margin-bottom: 8px;">
                        Catatan
                    </label>
                    <textarea name="notes" rows="4" placeholder="Tulis catatan (jika ada)"
                        style="width: 100%; background-color: #FFFDF8; border: 1px solid #96B8C8; border-radius: 14px; padding: 12px 16px; font-size: 12px; color: #5A3208; outline: none; resize: vertical; box-sizing: border-box; font-family: inherit;">{{ old('notes') }}</textarea>
                </div>

                <!-- Tombol SIMPAN di Kanan Bawah -->
                <div style="margin-top: 18px; display: flex; justify-content: flex-end;">
                    <button type="submit"
                        style="background-color: #EE5A08; color: #FFFFFF; padding: 10px 44px; border-radius: 12px; font-size: 13px; font-weight: 800; letter-spacing: 0.04em; border: none; cursor: pointer; box-shadow: 0 3px 8px rgba(238, 90, 8, 0.25);">
                        SIMPAN
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- KARTU BAWAH: Laporan Tutup Kas (Khusus Pemilik) -->
    @if(auth()->user()->isPemilik())
        <div style="background-color: #D2E8F8; border: 1px solid #8EC3E6; border-radius: 20px; padding: 16px 32px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.04);">
            <div style="font-size: 15px; font-weight: 800; color: #0C546C; margin-bottom: 8px;">
                Laporan
            </div>

            @forelse($riwayatTutupKas as $idx => $item)
                @php
                    $details = $item->details ? $item->details->keyBy('payment_method') : collect();
                    $waktuLaporan = ($item->closed_at ?? $item->created_at)?->format('H.i') ?? '-';
                    $namaPetugas = strtolower($item->creator->name ?? $item->user->name ?? 'pemilik');
                    $selisihTunai = (int) ($details['tunai']->difference ?? $item->diff_tunai ?? 0);
                    $selisihQris = (int) ($details['qris']->difference ?? $item->diff_qris ?? 0);
                    $selisihTransfer = (int) ($details['transfer']->difference ?? $item->diff_transfer ?? 0);
                    $sudahDiperiksa = ($item->status ?? '') === 'sudah_diperiksa' || !empty($item->reviewed_at);
                    $verifyUrl = Route::has('tutup-kas.reviewed')
                        ? route('tutup-kas.reviewed', $item->id)
                        : url('/tutup-kas/' . $item->id . '/diperiksa');
                @endphp

                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; {{ $idx > 0 ? 'margin-top: 12px; padding-top: 12px; border-top: 1px solid #B5D7EE;' : '' }}">
                    <div style="font-size: 11.5px; color: #1A5A7A; line-height: 1.6;">
                        <div style="font-weight: 700;">
                            Laporan #{{ $item->id }} · {{ $waktuLaporan }} · oleh {{ $namaPetugas }}
                        </div>
                        <div>
                            Tunai selisih {{ $selisihTunai < 0 ? '-Rp' : 'Rp' }}{{ number_format(abs($selisihTunai), 0, ',', '.') }}
                            · QRIS selisih {{ $selisihQris < 0 ? '-Rp' : 'Rp' }}{{ number_format(abs($selisihQris), 0, ',', '.') }}
                            · Transfer selisih {{ $selisihTransfer < 0 ? '-Rp' : 'Rp' }}{{ number_format(abs($selisihTransfer), 0, ',', '.') }}
                        </div>
                    </div>

                    <div>
                        @if(!$sudahDiperiksa)
                            <form action="{{ $verifyUrl }}" method="POST" style="margin: 0;">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    style="background-color: #0C546C; color: #FFFFFF; padding: 8px 22px; border-radius: 9999px; font-size: 11.5px; font-weight: 700; border: none; cursor: pointer;">
                                    Tandai Diperiksa
                                </button>
                            </form>
                        @else
                            <span style="display: inline-block; background-color: #CBE3B3; color: #3B5218; padding: 7px 18px; border-radius: 9999px; font-size: 11px; font-weight: 700;">
                                Sudah Diperiksa
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div style="font-size: 12px; color: #4A7D9B;">
                    Belum ada laporan tutup kas hari ini.
                </div>
            @endforelse
        </div>
    @endif
</div>
@endsection
