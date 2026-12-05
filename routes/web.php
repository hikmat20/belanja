<?php

use App\Http\Controllers\AssetLinksController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShoppingController;
use Illuminate\Support\Facades\Route;

// Verifikasi kepemilikan domain untuk aplikasi Android TWA (Bubblewrap).
Route::get('/.well-known/assetlinks.json', AssetLinksController::class)->name('assetlinks');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');

    // Lupa kata sandi lewat pertanyaan rahasia (tanpa email).
    Route::get('/lupa-sandi', [ForgotPasswordController::class, 'showUsername'])->name('password.request');
    Route::post('/lupa-sandi', [ForgotPasswordController::class, 'checkUsername'])->middleware('throttle:10,1')->name('password.username');
    Route::get('/lupa-sandi/verifikasi', [ForgotPasswordController::class, 'showReset'])->name('password.reset');
    Route::post('/lupa-sandi/verifikasi', [ForgotPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Master data (Tahap 1)
    Route::get('/barang', [ItemController::class, 'index'])->name('items.index');
    Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
    Route::put('/barang/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::patch('/barang/{item}/toggle', [ItemController::class, 'toggle'])->name('items.toggle');

    Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    // Belanja (Tahap 2)
    Route::get('/belanja', [ShoppingController::class, 'create'])->name('belanja');
    Route::post('/belanja', [ShoppingController::class, 'store'])->name('belanja.store');
    Route::post('/belanja/offline', [ShoppingController::class, 'syncOffline'])->middleware('throttle:30,1')->name('belanja.offline');
    Route::post('/belanja/barang', [ShoppingController::class, 'quickItem'])->name('belanja.item');

    // Riwayat
    Route::get('/riwayat', [HistoryController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/{transaction}/edit', [ShoppingController::class, 'edit'])->name('riwayat.edit');
    Route::put('/riwayat/{transaction}', [ShoppingController::class, 'update'])->name('riwayat.update');
    Route::delete('/riwayat/{transaction}', [HistoryController::class, 'destroy'])->name('riwayat.destroy');

    // Laporan
    Route::get('/laporan', [ReportController::class, 'index'])->name('laporan');
    Route::get('/laporan/ekspor', [ReportController::class, 'exportCsv'])->name('laporan.ekspor');
    Route::get('/laporan/cetak', [ReportController::class, 'printReport'])->name('laporan.cetak');

    // Pengaturan
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan/profil', [SettingsController::class, 'updateProfile'])->name('pengaturan.profil');
    Route::put('/pengaturan/keamanan', [SettingsController::class, 'updateSecurity'])->name('pengaturan.keamanan');
    Route::put('/pengaturan/sandi', [SettingsController::class, 'updatePassword'])->name('pengaturan.sandi');
    Route::post('/pengaturan/pengguna', [SettingsController::class, 'storeUser'])->name('pengaturan.pengguna.store');
    Route::put('/pengaturan/pengguna/{user}', [SettingsController::class, 'updateUser'])->name('pengaturan.pengguna.update');
    Route::patch('/pengaturan/pengguna/{user}/sandi', [SettingsController::class, 'resetPassword'])->name('pengaturan.pengguna.sandi');
    Route::delete('/pengaturan/pengguna/{user}', [SettingsController::class, 'destroyUser'])->name('pengaturan.pengguna.destroy');
});
