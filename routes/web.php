<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', fn () => redirect()->route('kasir.index'))->name('home');

    // Akses Kasir & Pemilik
    Route::middleware('role:kasir,pemilik')->group(function () {
        // UI-02 Kasir POS
        Route::get('/kasir', [KasirController::class, 'index'])->name('kasir.index');
        Route::post('/kasir/cart/add', [KasirController::class, 'addToCart'])->name('kasir.cart.add');
        Route::post('/kasir/cart/update', [KasirController::class, 'updateCart'])->name('kasir.cart.update');
        Route::post('/kasir/cart/remove', [KasirController::class, 'removeCart'])->name('kasir.cart.remove');
        Route::post('/kasir/cart/layanan', [KasirController::class, 'setLayanan'])->name('kasir.cart.layanan');
        Route::post('/kasir/cart/clear', [KasirController::class, 'clearCart'])->name('kasir.cart.clear');

        // UI-03 Pembayaran & Nota
        Route::get('/pembayaran', [KasirController::class, 'payment'])->name('kasir.payment');
        Route::post('/pembayaran', [KasirController::class, 'checkout'])->name('kasir.checkout');
        Route::get('/nota/{idTransaksi}', [KasirController::class, 'nota'])->name('kasir.nota');

        // UI-04 Riwayat Transaksi (lihat saja untuk kasir)
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

        // UI-05 Stok Periodik
        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::post('/stok', [StokController::class, 'store'])->name('stok.store');

        // UI-06 Closing Harian
        Route::get('/closing', [LaporanController::class, 'daily'])->name('laporan.harian');
    });

    // Akses Khusus Pemilik
    Route::middleware('role:pemilik')->group(function () {
        // Pembatalan Transaksi (tidak pernah menghapus data)
        Route::post('/riwayat/{idTransaksi}/batal', [RiwayatController::class, 'cancel'])->name('riwayat.cancel');

        // UI-06 Laporan Bulanan
        Route::get('/laporan/bulanan', [LaporanController::class, 'monthly'])->name('laporan.bulanan');

        // UI-07 Kelola Menu (tidak pernah menghapus menu)
        Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
        Route::post('/menu', [MenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{idMenu}', [MenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{idMenu}/status', [MenuController::class, 'toggleStatus'])->name('menu.toggle');

        // UI-08 Kelola Pengguna
        Route::get('/pengguna', [UserController::class, 'index'])->name('pengguna.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('pengguna.store');
        Route::put('/pengguna/{idUser}', [UserController::class, 'update'])->name('pengguna.update');
    });
});
