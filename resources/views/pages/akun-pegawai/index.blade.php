@extends('layouts.app')
@section('header_title', 'AKUN PEGAWAI')

@section('content')
@php
    $daftarAkun = $employees ?? $users ?? collect();
@endphp

<style>
    .akun-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .akun-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .akun-scroll::-webkit-scrollbar-thumb {
        background-color: #499EB8;
        border-radius: 9999px;
    }
    .modal-blue-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .modal-blue-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .modal-blue-scroll::-webkit-scrollbar-thumb {
        background-color: #0C546C;
        border-radius: 9999px;
    }
    .modal-orange-scroll::-webkit-scrollbar {
        width: 7px;
    }
    .modal-orange-scroll::-webkit-scrollbar-track {
        background: transparent;
    }
    .modal-orange-scroll::-webkit-scrollbar-thumb {
        background-color: #EE5A08;
        border-radius: 9999px;
    }
</style>

<div x-data="{
    addModalOpen: false,
    editModalOpen: false,
    deleteModalOpen: false,
    editAction: '',
    deleteAction: '',
    editData: {
        id: null,
        name: '',
        username: '',
        password: '',
        is_active: '1'
    },

    openAddModal() {
        this.addModalOpen = true;
    },

    openEditModal(user) {
        this.editAction = '/akun-pegawai/' + user.id;
        this.deleteAction = '/akun-pegawai/' + user.id;
        this.editData = {
            id: user.id,
            name: user.name,
            username: user.username,
            password: '',
            is_active: user.is_active ? '1' : '0'
        };
        this.editModalOpen = true;
    },

    triggerDeleteConfirm() {
        this.editModalOpen = false;
        this.deleteModalOpen = true;
    }
}" style="max-width: 1120px; margin: 0 auto;">

    <!-- Notifikasi Sukses / Error -->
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

    <!-- Bar Atas: Tombol Tambah di Pojok Kanan Atas -->
    <div style="display: flex; justify-content: flex-end; margin-bottom: 14px;">
        <button type="button" @click="openAddModal()"
            style="background-color: #CBE3B3; color: #3B5218; padding: 8px 26px; border-radius: 8px; font-size: 12px; font-weight: 700; border: none; cursor: pointer;">
            Tambah
        </button>
    </div>

    <!-- Kontainer Tabel Akun Pegawai (Persis Mockup) -->
    <div style="background-color: #FFFFFF; border-radius: 22px; box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05); border: 1px solid #D9E5EC; overflow: hidden;">
        <div class="akun-scroll" style="max-height: 410px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12.5px;">
                <thead style="position: sticky; top: 0; z-index: 10;">
                    <tr style="background-color: #499EB8; color: #FFFFFF; font-weight: 700;">
                        <th style="padding: 14px 20px 14px 40px;">Nama</th>
                        <th style="padding: 14px 20px;">Username</th>
                        <th style="padding: 14px 20px;">Peran</th>
                        <th style="padding: 14px 20px;">Status</th>
                        <th style="padding: 14px 40px 14px 20px; width: 120px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftarAkun as $idx => $emp)
                        <tr style="background-color: {{ $idx % 2 === 0 ? '#FFFFFF' : '#FAF2DE' }};">
                            <td style="padding: 11px 20px 11px 40px; font-weight: 500; color: #333333;">
                                {{ $emp->name }}
                            </td>
                            <td style="padding: 11px 20px; color: #333333;">
                                {{ $emp->username }}
                            </td>
                            <td style="padding: 11px 20px; color: #333333;">
                                {{ $emp->isPemilik() ? 'Pemilik' : 'Pegawai' }}
                            </td>
                            <td style="padding: 11px 20px; color: #333333;">
                                {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                            </td>
                            <td style="padding: 11px 40px 11px 20px; text-align: right;">
                                <button type="button"
                                    @click="openEditModal({{ json_encode([
                                        'id' => $emp->id,
                                        'name' => $emp->name,
                                        'username' => $emp->username,
                                        'is_active' => (bool) $emp->is_active,
                                    ]) }})"
                                    style="background-color: #F8C46D; color: #5A3208; padding: 4px 20px; border-radius: 9999px; font-size: 11px; font-weight: 700; border: none; cursor: pointer;">
                                    Ubah
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding: 56px 20px; text-align: center; color: #94A3B8;">
                                Belum ada akun pegawai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 1. MODAL TAMBAH AKUN PEGAWAI (Persis Mockup Biru Muda #CEE7F6) -->
    <div x-show="addModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div @click.away="addModalOpen = false"
                 style="background-color: #CEE7F6; width: 100%; max-width: 530px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20); padding: 28px 32px; box-sizing: border-box;">

                <h3 style="font-size: 21px; font-weight: 800; color: #0C546C; margin: 0 0 18px 0;">
                    Tambah Akun Pegawai
                </h3>

                <form action="{{ route('akun-pegawai.store') }}" method="POST">
                    @csrf

                    <div class="modal-blue-scroll" style="max-height: 330px; overflow-y: auto; padding-right: 14px; display: flex; flex-direction: column; gap: 14px;">
                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Nama</label>
                            <input type="text" name="name" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Username</label>
                            <input type="text" name="username" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Password</label>
                            <input type="password" name="password" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #0C546C; margin-bottom: 6px;">Status</label>
                            <select name="is_active" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #0C546C; border: none; outline: none; box-sizing: border-box; cursor: pointer;">
                                <option value="1" selected>Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tombol BATAL & SIMPAN di Bawah Tengah -->
                    <div style="margin-top: 24px; display: flex; justify-content: center; align-items: center; gap: 14px;">
                        <button type="button" @click="addModalOpen = false"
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

    <!-- 2. MODAL UBAH AKUN (Persis Mockup Oranye #FBC47C dengan tombol HAPUS, BATAL, SIMPAN) -->
    <div x-show="editModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div @click.away="editModalOpen = false"
                 style="background-color: #FBC47C; width: 100%; max-width: 530px; border-radius: 26px; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20); padding: 28px 32px; box-sizing: border-box;">

                <h3 style="font-size: 21px; font-weight: 800; color: #4E2A05; margin: 0 0 18px 0;">
                    Ubah Akun
                </h3>

                <form :action="editAction" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="modal-orange-scroll" style="max-height: 330px; overflow-y: auto; padding-right: 14px; display: flex; flex-direction: column; gap: 14px;">
                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">Nama</label>
                            <input type="text" name="name" x-model="editData.name" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">Username</label>
                            <input type="text" name="username" x-model="editData.username" placeholder="Isi disini" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">Password (kosongkan jika tidak diubah)</label>
                            <input type="password" name="password" x-model="editData.password" placeholder="Isi disini"
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; color: #5A3208; margin-bottom: 6px;">Status</label>
                            <select name="is_active" x-model="editData.is_active" required
                                style="width: 100%; background-color: #FFFFFF; border-radius: 9999px; padding: 10px 18px; font-size: 12.5px; color: #5A3208; border: none; outline: none; box-sizing: border-box; cursor: pointer;">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <!-- Baris Tombol Bawah: HAPUS di Kiri, BATAL & SIMPAN di Kanan -->
                    <div style="margin-top: 24px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <button type="button" @click="triggerDeleteConfirm()"
                            style="background-color: #B81414; color: #FFFFFF; border: none; padding: 10px 26px; border-radius: 9999px; font-size: 12px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                            HAPUS
                        </button>

                        <div style="display: flex; align-items: center; gap: 12px;">
                            <button type="button" @click="editModalOpen = false"
                                style="background-color: #FFFFFF; color: #A61C1C; border: 2px solid #A61C1C; padding: 8px 30px; border-radius: 9999px; font-size: 12px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                                BATAL
                            </button>
                            <button type="submit"
                                style="background-color: #EE5A08; color: #FFFFFF; border: none; padding: 10px 32px; border-radius: 9999px; font-size: 12px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                                SIMPAN
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 3. MODAL KONFIRMASI HAPUS AKUN (Persis Mockup Merah Muda #FBD2D2) -->
    <div x-show="deleteModalOpen" x-cloak
         style="position: fixed; inset: 0; z-index: 50; background-color: rgba(0, 0, 0, 0.35);">
        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 16px; box-sizing: border-box;">
            <div @click.away="deleteModalOpen = false"
                 style="background-color: #FBD2D2; width: 100%; max-width: 470px; border-radius: 26px; padding: 38px 32px; text-align: center; box-shadow: 0 14px 34px rgba(0, 0, 0, 0.20);">
                <p style="color: #B81414; font-weight: 800; font-size: 19px; margin: 0 0 28px 0; line-height: 1.4;">
                    Apakah anda yakin<br>
                    mengapus akun <span x-text="editData.name"></span>?
                </p>
                <form :action="deleteAction" method="POST" style="display: flex; justify-content: center; align-items: center; gap: 14px;">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false"
                        style="background-color: #FFFFFF; color: #B81414; border: 2px solid #B81414; padding: 8px 34px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                        BATAL
                    </button>
                    <button type="submit"
                        style="background-color: #B81414; color: #FFFFFF; border: none; padding: 10px 44px; border-radius: 9999px; font-size: 12.5px; font-weight: 800; text-transform: uppercase; cursor: pointer;">
                        YA
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
