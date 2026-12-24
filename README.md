# Aplikasi Toko Bahan Kue Jati Jajar

Sistem Informasi Inventori dan Point of Sale (POS) berbasis web untuk operasional **Toko Bahan Kue Jati Jajar**. Proyek ini dikembangkan menggunakan framework **Laravel** pada branch **`rpl`** untuk memenuhi dokumentasi dan implementasi Rekayasa Perangkat Lunak (RPL).

---

## Daftar Isi
1. [Metode Pengembangan Agile (Scrum - 1 Bulan)](#1-metode-pengembangan-agile-scrum---1-bulan)
2. [Reuse Software (CBSE, DSE, dan SOA)](#2-reuse-software-cbse-dse-dan-soa)
3. [Arsitektur Framework MVC (Laravel)](#3-arsitektur-framework-mvc-laravel)
4. [Cross-Cutting Concerns (AOP)](#4-cross-cutting-concerns-aop)
5. [Cara Menjalankan Proyek](#5-cara-menjalankan-proyek)

---

## 1. Metode Pengembangan Agile (Scrum - 1 Bulan)

Pengembangan aplikasi ini menerapkan metode **Agile (Scrum)** dalam siklus **4 minggu (1 bulan)** agar setiap fitur dapat dibangun, diuji, dan dievaluasi secara bertahap.

### Pembagian Peran (*Assigned Roles*)
| Peran | Tanggung Jawab Utama |
| :--- | :--- |
| **Product Owner (PO)** | Menentukan prioritas fitur utama (inventori, kasir, tutup kas, laporan), menyusun *Product Backlog*, dan memvalidasi hasil akhir aplikasi. |
| **Scrum Master** | Memfasilitasi koordinasi tim (*Daily Stand-up*, *Sprint Planning*, *Sprint Review*), memantau progres di GitHub, dan membantu mengatasi hambatan teknis. |
| **Backend Developer** | Merancang database (`tokobahankuejatijajar.sql`), mengelola *Model*, *Controller*, *Service Layer*, *Middleware* keamanan, serta implementasi AOP. |
| **Frontend / UI Developer** | Membangun antarmuka pengguna responsif menggunakan **Blade Template** dan **Tailwind CSS** (`resources/views/`). |
| **QA / Tester** | Melakukan pengujian fungsional (alur kasir, stok otomatis, export PDF/Excel, hak akses) dan memastikan log aktivitas AOP berjalan dengan baik. |

### Aktivitas Proyek Selama 1 Bulan (4 Minggu)
| Minggu | Fase & Aktivitas | Output / *Deliverable* |
| :--- | :--- | :--- |
| **Minggu 1** | **Sprint Planning & Setup Pondasi**<br>Analisis kebutuhan, desain skema database, instalasi Laravel & Tailwind CSS, konfigurasi repository GitHub, serta pengembangan sistem autentikasi. | `LoginController`, `EmployeeController`, middleware `EnsureActiveUser` & `EnsureRole`, dan struktur awal database. |
| **Minggu 2** | **Core Feature Development (Inventori & Kasir)**<br>Implementasi modul master barang, barang masuk, transaksi kasir, beserta *Daily Scrum* rutin untuk sinkronisasi progres. | `ProductController`, `StockInController`, `KasirController`, `StockService`, dan `CheckoutService`. |
| **Minggu 3** | **Reporting, Cash Closing & Enhancement**<br>Pengembangan fitur tutup kas harian, riwayat transaksi, export laporan PDF/Excel, dashboard Pemilik/Pegawai, dan fitur chatbot. | `CashClosingController`, `TransactionController`, `ReportController`, `SalesReportExport`, `ChatbotController`, dan `DashboardController`. |
| **Minggu 4** | **Testing, AOP Integration & Sprint Review**<br>Penambahan *Cross-Cutting Concerns* (Activity Logging), pengujian fungsional (*Unit/Feature Testing*), perbaikan *bug*, serta penyusunan dokumentasi akhir di branch `rpl`. | `LogUserActivity` middleware, aplikasi siap digunakan, dan dokumentasi `README.md` lengkap. |

---

## 2. Reuse Software (CBSE, DSE, dan SOA)

Aplikasi ini menerapkan konsep penggunaan ulang perangkat lunak (*Software Reuse*) melalui tiga pendekatan:

### A. CBSE (*Component-Based Software Engineering*)
Membangun sistem dengan merakit komponen antarmuka dan paket pihak ketiga yang dapat dipakai ulang:
* **Blade UI Components (`resources/views/components/`):** Komponen `header.blade.php`, `sidebar.blade.php`, dan `chatbot.blade.php` dipanggil ulang di berbagai halaman melalui layout utama `Layouts/app.blade.php`.
* **Composer & NPM Packages:** Memanfaatkan *library* eksternal di `composer.json` dan `package.json`, seperti paket export laporan Excel (`app/Exports/SalesReportExport.php`), Tailwind CSS, dan Vite.

### B. DSE (*Domain-Specific Engineering*)
Perancangan aplikasi disesuaikan dengan domain spesifik **Retail / POS Toko Bahan Kue**, sehingga pola struktur datanya dapat dipakai ulang pada sistem toko ritel serupa:
* Konfigurasi khusus domain: `config/jatijajar.php`
* Modul standar operasional toko: `StockIn` (barang masuk), `StockMovement` (pergerakan stok), `CashClosing` (tutup kas), dan `Supplier`.

### C. SOA (*Service-Oriented Architecture*)
Logika bisnis dipisahkan ke dalam *Service Layer* di folder `app/Services/` agar tidak menumpuk di Controller dan dapat digunakan ulang oleh berbagai bagian sistem:
* `CheckoutService.php` — layanan pemrosesan transaksi kasir.
* `StockService.php` — layanan pengelolaan penambahan dan pengurangan stok.
* `CashClosingService.php` — layanan perhitungan dan penutupan kas harian.
* `ReportService.php` — layanan pengolahan data laporan penjualan.
* `ChatbotService.php` — layanan pemrosesan pesan chatbot.

---

## 3. Arsitektur Framework MVC (Laravel)

Proyek ini dibangun menggunakan **Laravel** dengan pemisahan tanggung jawab berdasarkan pola **Model–View–Controller (MVC)**:

* **Model (`app/Models/`):** Mengelola interaksi dan relasi data ke database menggunakan Eloquent ORM (`Product`, `Category`, `Unit`, `Supplier`, `Transaction`, `TransactionItem`, `StockIn`, `StockMovement`, `CashClosing`, `CashClosingDetail`, `User`, `ChatMessage`).
* **View (`resources/views/`):** Menampilkan antarmuka pengguna menggunakan *templating engine* **Blade** yang dibagi ke dalam `Layouts/`, `components/`, dan `pages/` (`auth`, `dashboard`, `barang`, `barang-masuk`, `kasir`, `riwayat`, `tutup-kas`, `laporan`, `akun-pegawai`).
* **Controller (`app/Http/Controllers/`):** Menghubungkan *Model/Service* dengan *View*, memvalidasi request dari `routes/web.php`, dan mengembalikan respons (`Auth/LoginController`, `DashboardController`, `EmployeeController`, `ProductController`, `StockInController`, `KasirController`, `TransactionController`, `CashClosingController`, `ReportController`, `ChatbotController`).

---

## 4. Cross-Cutting Concerns (AOP)

Proyek ini menerapkan konsep **Aspect-Oriented Programming (AOP)** atau *Cross-Cutting Concerns* melalui **Laravel Middleware** dan fitur global framework sehingga fungsi lintas-modul tidak perlu ditulis berulang di setiap Controller:

1. **Activity Logging (`app/Http/Middleware/LogUserActivity.php`) — *Implementasi Baru di Branch `rpl`***
   * Didaftarkan secara global pada grup `web` di `bootstrap/app.php`.
   * Otomatis mencatat setiap aktivitas perubahan data oleh pengguna yang sedang login (`POST`, `PUT`, `PATCH`, `DELETE`) ke dalam `storage/logs/laravel.log` dengan penanda `AOP_USER_ACTIVITY`.
   * Informasi yang dicatat: `user_id`, `name`, `role`, `method`, `url`, `ip`, dan `status` HTTP.
2. **Keamanan & Otorisasi Akun (`app/Http/Middleware/`)**
   * `EnsureActiveUser.php` — memastikan hanya akun dengan status aktif yang dapat mengakses sistem.
   * `EnsureRole.php` — membatasi hak akses rute berdasarkan peran pengguna (*Pemilik* vs *Pegawai*).
3. **Audit Trail Data (`app/Models/StockMovement.php`)**
   * Mencatat seluruh riwayat keluar-masuk pergerakan stok barang secara terpusat.
4. **Logging & Caching Global (`config/logging.php` & `config/cache.php`)**
   * Konfigurasi terpusat untuk pencatatan error/log sistem dan manajemen *cache* aplikasi.

---

## 5. Cara Menjalankan Proyek

1. **Clone repository dan pindah ke branch `rpl`:**
   ```bash
   git clone [https://github.com/RedzwanLisanShidqi/tokobahankuejatijajar.git](https://github.com/RedzwanLisanShidqi/tokobahankuejatijajar.git)
   cd tokobahankuejatijajar
   git checkout rpl