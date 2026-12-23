<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CashClosingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\TransactionController;

Route::get('/', function () {
    return auth()->check() ? redirect('/dashboard') : redirect('/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kasir
    Route::get('/kasir', [KasirController::class, 'index'])->name('kasir');
    Route::post('/kasir/transaksi', [KasirController::class, 'store'])->name('kasir.store');

    // Riwayat Transaksi
    Route::get('/riwayat-transaksi', [TransactionController::class, 'index'])->name('riwayat');
    Route::get('/riwayat-transaksi/{transaction}', [TransactionController::class, 'show'])->name('riwayat.show');

    // Data Barang
    Route::get('/barang', [ProductController::class, 'index'])->name('barang');
    Route::middleware('role:pemilik')->group(function () {
        Route::post('/barang', [ProductController::class, 'store'])->name('barang.store');
        Route::put('/barang/{product}', [ProductController::class, 'update'])->name('barang.update');
        Route::delete('/barang/{product}', [ProductController::class, 'destroy'])->name('barang.destroy');
        Route::get('/barang/{product}/riwayat-stok', [ProductController::class, 'stockHistory'])->name('barang.riwayat-stok');
    });

    // Barang Masuk
    Route::get('/barang-masuk', [StockInController::class, 'index'])->name('barang-masuk');
    Route::post('/barang-masuk', [StockInController::class, 'store'])->name('barang-masuk.store');
    Route::patch('/barang-masuk/{stockIn}/modal', [StockInController::class, 'updateCostPrice'])
        ->middleware('role:pemilik')
        ->name('barang-masuk.modal');

    // Tutup Kas
    Route::get('/tutup-kas', [CashClosingController::class, 'index'])->name('tutup-kas');
    Route::post('/tutup-kas', [CashClosingController::class, 'store'])->name('tutup-kas.store');
    Route::patch('/tutup-kas/{cashClosing}/diperiksa', [CashClosingController::class, 'markReviewed'])
        ->middleware('role:pemilik')
        ->name('tutup-kas.reviewed');

    // Chatbot
    Route::get('/chatbot/riwayat', [ChatbotController::class, 'history'])->name('chatbot.history');
    Route::post('/chatbot', [ChatbotController::class, 'send'])->name('chatbot.send');

    // Khusus Pemilik (Superadmin)
    Route::middleware('role:pemilik')->group(function () {
        // Akun Pegawai
        Route::get('/akun-pegawai', [EmployeeController::class, 'index'])->name('akun-pegawai');
        Route::post('/akun-pegawai', [EmployeeController::class, 'store'])->name('akun-pegawai.store');
        Route::put('/akun-pegawai/{user}', [EmployeeController::class, 'update'])->name('akun-pegawai.update');
        Route::patch('/akun-pegawai/{user}/nonaktifkan', [EmployeeController::class, 'deactivate'])->name('akun-pegawai.deactivate');
        Route::delete('/akun-pegawai/{user}', [EmployeeController::class, 'destroy'])->name('akun-pegawai.destroy');

        // Laporan & Export
        Route::get('/laporan', [ReportController::class, 'index'])->name('laporan');
        Route::get('/laporan/export/pdf', [ReportController::class, 'exportPdf'])->name('laporan.export.pdf');
        Route::get('/laporan/export/excel', [ReportController::class, 'exportExcel'])->name('laporan.export.excel');
    });
});