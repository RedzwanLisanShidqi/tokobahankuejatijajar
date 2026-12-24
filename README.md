# Aplikasi Toko Bahan Kue Jati Jajar

Sistem Informasi Inventori dan Point of Sale (POS) berbasis web untuk mendukung operasional **Toko Bahan Kue Jati Jajar**. Dibangun menggunakan framework **Laravel**, **Blade Template**, **Tailwind CSS**, dan database **MySQL**.

---

## Fitur Utama
* **Autentikasi & Hak Akses:** Login pengguna dengan pemisahan peran antara **Pemilik** dan **Pegawai**, serta validasi status akun aktif.
* **Dashboard:** Ringkasan informasi operasional yang disesuaikan untuk Pemilik dan Pegawai.
* **Manajemen Master Barang:** Pengelolaan data produk, kategori, satuan, dan supplier.
* **Barang Masuk & Pergerakan Stok:** Pencatatan stok masuk dan pelacakan riwayat perubahan stok (*stock movement*).
* **Kasir (POS):** Proses transaksi penjualan dan pengurangan stok otomatis.
* **Riwayat Transaksi:** Pemantauan daftar transaksi penjualan yang sudah terjadi.
* **Tutup Kas:** Pencatatan dan rekonsiliasi penutupan kas harian.
* **Laporan Penjualan:** Rekap laporan yang mendukung ekspor ke format **PDF** dan **Excel**.
* **Manajemen Akun Pegawai:** Pengelolaan akun pegawai oleh pemilik toko.
* **Chatbot:** Fitur asisten interaktif terintegrasi di dalam aplikasi.

---

## Arsitektur & Konsep Rekayasa Perangkat Lunak

### 1. Metode Pengembangan Agile (Scrum - 1 Bulan)
* **Product Owner:** Menentukan prioritas fitur utama dan memvalidasi hasil akhir.
* **Scrum Master:** Memfasilitasi koordinasi tim, *Daily Stand-up*, dan memantau progres.
* **Backend Developer:** Mengelola database, Model, Controller, Service Layer, dan Middleware.
* **Frontend / UI Developer:** Merancang antarmuka responsif menggunakan Blade & Tailwind CSS.
* **QA / Tester:** Menguji fungsionalitas alur transaksi, stok, laporan, dan hak akses.

| Minggu | Fase & Aktivitas | Deliverable |
| :--- | :--- | :--- |
| Minggu 1 | Sprint Planning & Setup Pondasi | Database, autentikasi, manajemen pegawai, middleware keamanan |
| Minggu 2 | Core Feature Development | Modul barang, barang masuk, kasir, `StockService`, `CheckoutService` |
| Minggu 3 | Reporting, Cash Closing & Enhancement | Tutup kas, riwayat transaksi, laporan PDF/Excel, dashboard, chatbot |
| Minggu 4 | Testing & Sprint Review | Pengujian, perbaikan bug, dan dokumentasi akhir |

### 2. Reuse Software (CBSE, DSE, dan SOA)
* **CBSE (*Component-Based Software Engineering*):** Menggunakan komponen antarmuka Blade di `resources/views/components/` (`header.blade.php`, `sidebar.blade.php`, `chatbot.blade.php`) serta paket eksternal di `composer.json` dan `package.json` (seperti export Excel `SalesReportExport.php`, Tailwind CSS, dan Vite).
* **DSE (*Domain-Specific Engineering*):** Dirancang untuk domain spesifik retail/POS toko bahan kue (`config/jatijajar.php`, `StockIn`, `StockMovement`, `CashClosing`, dan `Supplier`).
* **SOA (*Service-Oriented Architecture*):** Pemisahan logika bisnis ke *Service Layer* di dalam folder `app/Services/` (`CashClosingService`, `ChatbotService`, `CheckoutService`, `ReportService`, `StockService`).

### 3. Arsitektur MVC (Laravel)
* **Model (`app/Models/`):** `Product`, `Category`, `Unit`, `Supplier`, `Transaction`, `TransactionItem`, `StockIn`, `StockMovement`, `CashClosing`, `CashClosingDetail`, `User`, `ChatMessage`.
* **View (`resources/views/`):** Template Blade yang terorganisasi dalam `Layouts/`, `components/`, dan `pages/` (`auth`, `dashboard`, `barang`, `barang-masuk`, `kasir`, `riwayat`, `tutup-kas`, `laporan`, `akun-pegawai`).
* **Controller (`app/Http/Controllers/`):** `Auth/LoginController`, `DashboardController`, `EmployeeController`, `ProductController`, `StockInController`, `KasirController`, `TransactionController`, `CashClosingController`, `ReportController`, `ChatbotController`.

### 4. Cross-Cutting Concerns (AOP)
* **Keamanan & Otorisasi (`app/Http/Middleware/`):**
  * `EnsureActiveUser.php` — memastikan hanya akun aktif yang dapat mengakses sistem.
  * `EnsureRole.php` — membatasi hak akses rute berdasarkan peran pengguna.
* **Audit Trail (`app/Models/StockMovement.php`):** Mencatat riwayat pergerakan stok barang secara terpusat.
* **Logging & Caching:** Dikonfigurasi secara global melalui `config/logging.php` dan `config/cache.php`.

---

## Cara Menjalankan Proyek

1. **Clone repository:**
   ```bash
   git clone [https://github.com/RedzwanLisanShidqi/tokobahankuejatijajar.git](https://github.com/RedzwanLisanShidqi/tokobahankuejatijajar.git)
   cd tokobahankuejatijajar