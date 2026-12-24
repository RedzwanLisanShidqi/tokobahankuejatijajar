<div align="center">
  <img src="public/images/logo-jatijajar.png" alt="Logo Toko Bahan Kue Jatijajar" width="120" />

  # Toko Bahan Kue Jatijajar

  **Sistem Informasi Point of Sale (POS) & Manajemen Inventaris Berbasis Web**

  ![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
  ![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
  ![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)
  ![Vite](https://img.shields.io/badge/Vite-646CFF?style=for-the-badge&logo=vite&logoColor=white)
  ![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)

  <p align="center">
    Aplikasi operasional toko untuk mengelola kasir (POS), stok barang, barang masuk, tutup kas harian, laporan penjualan (PDF & Excel), manajemen akun pegawai, serta asisten chatbot internal.
  </p>
</div>

---

## Daftar Isi

- [Tentang Aplikasi](#tentang-aplikasi)
- [Fitur Utama](#fitur-utama)
- [Hak Akses Pengguna](#hak-akses-pengguna)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Struktur Proyek](#struktur-proyek)
- [Panduan Instalasi](#panduan-instalasi)
- [Menjalankan Pengujian](#menjalankan-pengujian)
- [Catatan Pengembangan](#catatan-pengembangan)

---

## Tentang Aplikasi

**Toko Bahan Kue Jatijajar** adalah aplikasi web yang dirancang untuk mempermudah operasional harian toko bahan kue. Seluruh alur kerja—mulai dari pencatatan master data barang, penerimaan stok masuk dari supplier, transaksi kasir, penutupan kas (rekonsiliasi harian), hingga pembuatan laporan penjualan—terintegrasi dalam satu sistem terpusat dengan arsitektur **Service Layer** agar kode tetap rapi dan mudah dipelihara.

---

## Fitur Utama

| Modul | Deskripsi | Komponen Utama |
| :--- | :--- | :--- |
| **Autentikasi & Keamanan** | Login pengguna dengan pengecekan status aktif dan pembatasan akses berbasis peran. | `LoginController`, `EnsureActiveUser`, `EnsureRole` |
| **Dashboard Adaptif** | Ringkasan operasional yang dibedakan antara tampilan Pemilik dan Pegawai. | `DashboardController`, `pages/dashboard/` |
| **Master Barang & Inventaris** | Pengelolaan produk, kategori, satuan, dan data supplier. | `ProductController`, `Product`, `Category`, `Unit`, `Supplier` |
| **Barang Masuk & Stok** | Pencatatan stok masuk serta pelacakan riwayat pergerakan stok barang. | `StockInController`, `StockService`, `StockIn`, `StockMovement` |
| **Kasir (POS)** | Antarmuka transaksi penjualan dan proses *checkout* terstruktur. | `KasirController`, `CheckoutService`, `Transaction`, `TransactionItem` |
| **Riwayat Transaksi** | Pemantauan daftar dan detail transaksi penjualan yang telah selesai. | `TransactionController`, `pages/riwayat/` |
| **Tutup Kas Harian** | Pencatatan dan rekonsiliasi kas harian beserta rinciannya. | `CashClosingController`, `CashClosingService`, `CashClosing`, `CashClosingDetail` |
| **Laporan Penjualan** | Rekapitulasi laporan dengan dukungan ekspor ke **PDF** dan **Excel**. | `ReportController`, `ReportService`, `SalesReportExport` |
| **Manajemen Akun Pegawai** | Pengelolaan data dan akses akun pegawai toko. | `EmployeeController`, `pages/akun-pegawai/` |
| **Chatbot Asisten** | Asisten interaktif yang terintegrasi langsung di antarmuka aplikasi. | `ChatbotController`, `ChatbotService`, `ChatMessage` |

---

## Hak Akses Pengguna

Aplikasi menggunakan middleware `EnsureRole` dan `EnsureActiveUser` untuk memisahkan akses berdasarkan peran akun:

- **Pemilik** — Memiliki dashboard khusus (`pemilik.blade.php`) untuk memantau operasional, laporan, dan pengelolaan sistem.
- **Pegawai** — Memiliki dashboard khusus (`pegawai.blade.php`) yang berfokus pada aktivitas operasional harian seperti kasir dan pengelolaan stok.

---

## Teknologi yang Digunakan

- **Backend:** PHP, Laravel
- **Frontend:** Blade Template Engine, Tailwind CSS, Vite
- **Database:** MySQL / MariaDB (disertakan dump database `tokobahankuejatijajar.sql`)
- **Ekspor Dokumen:** PDF (`pages/laporan/pdf.blade.php`, `export-pdf.blade.php`) & Excel (`SalesReportExport.php`)

---

## Struktur Proyek

```text
tokobahankuejatijajar-main/
├── app/
│   ├── Exports/
│   │   └── SalesReportExport.php       # Ekspor laporan penjualan ke Excel
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/LoginController.php
│   │   │   ├── CashClosingController.php
│   │   │   ├── ChatbotController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── EmployeeController.php
│   │   │   ├── KasirController.php
│   │   │   ├── ProductController.php
│   │   │   ├── ReportController.php
│   │   │   ├── StockInController.php
│   │   │   └── TransactionController.php
│   │   └── Middleware/
│   │       ├── EnsureActiveUser.php    # Validasi status aktif akun
│   │       └── EnsureRole.php          # Validasi peran (role) pengguna
│   ├── Models/                         # Model Eloquent (Product, Transaction, CashClosing, dll.)
│   └── Services/                       # Layer logika bisnis aplikasi
│       ├── CashClosingService.php
│       ├── ChatbotService.php
│       ├── CheckoutService.php
│       ├── ReportService.php
│       └── StockService.php
├── config/
│   └── jatijajar.php                   # Konfigurasi khusus aplikasi
├── database/
│   ├── factories/
│   ├── migrations/                     # Migrasi tabel bawaan Laravel
│   └── seeders/
├── public/images/
│   ├── background_logo.png
│   └── logo-jatijajar.png
├── resources/views/
│   ├── Layouts/app.blade.php           # Layout utama aplikasi
│   ├── components/                     # Header, sidebar, dan widget chatbot
│   └── pages/                          # Halaman tiap modul fitur
├── routes/
│   └── web.php                         # Definisi rute web aplikasi
└── tokobahankuejatijajar.sql           # Dump struktur & data awal database