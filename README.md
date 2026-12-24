<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

## Dokumentasi Rekayasa Perangkat Lunak (RPL)

### 1. Metode Pengembangan Agile (Scrum - 1 Bulan)
* **Product Owner:** Menentukan prioritas fitur & validasi hasil akhir.
* **Scrum Master:** Memfasilitasi koordinasi tim & memantau progres.
* **Backend Developer:** Mengelola database, Model, Service, Controller, dan Middleware.
* **Frontend Developer:** Merancang UI dengan Blade & Tailwind CSS.
* **QA / Tester:** Menguji fungsionalitas dan keamanan hak akses.

| Minggu | Aktivitas | Deliverable |
| :--- | :--- | :--- |
| Minggu 1 | Sprint Planning & Setup | Autentikasi, manajemen pegawai, middleware keamanan |
| Minggu 2 | Core Feature Development | Modul barang, stok masuk, kasir, `StockService`, `CheckoutService` |
| Minggu 3 | Reporting & Enhancement | Tutup kas, laporan PDF/Excel, chatbot, dashboard |
| Minggu 4 | Testing & Sprint Review | Pengujian, perbaikan bug, dokumentasi akhir |

### 2. Reuse Software
* **CBSE:** Komponen antarmuka Blade di `resources/views/components/` serta paket Composer/NPM.
* **DSE:** Arsitektur domain spesifik POS/Toko Bahan Kue (`config/jatijajar.php`, `StockIn`, `CashClosing`).
* **SOA:** Pemisahan logika bisnis ke *Service Layer* (`app/Services/`).

### 3. Arsitektur MVC (Laravel)
* **Model:** `app/Models/` (Eloquent ORM)
* **View:** `resources/views/` (Blade Template)
* **Controller:** `app/Http/Controllers/`

### 4. Cross-Cutting Concerns (AOP)
* `app/Http/Middleware/EnsureActiveUser.php` (Keamanan status akun)
* `app/Http/Middleware/EnsureRole.php` (Otorisasi hak akses)
* `app/Http/Middleware/LogUserActivity.php` (Activity Logging otomatis)
