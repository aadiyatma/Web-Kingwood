<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CheckoutController as AdminCheckoutController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HousekeepingController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\ReservasiController;
use App\Http\Controllers\Guest\BookingController;
use App\Http\Controllers\Guest\CheckoutController;
use App\Http\Controllers\Guest\HomeController;
use App\Http\Controllers\Guest\KatalogController;
use App\Http\Controllers\Guest\MidtransController;
use App\Http\Controllers\Guest\VaSimulatorController;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\StaffAuth;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

/* ===================== TAMU ===================== */
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/kamar', [KatalogController::class, 'index'])->name('katalog');
Route::get('/kamar/{slug}', [KatalogController::class, 'show'])->name('kamar.detail');

// Dari halaman detail kamar langsung ke data pemesan (tanpa keranjang)
Route::post('/pesan', [BookingController::class, 'mulai'])->name('pesan.mulai');
Route::get('/pemesan', [CheckoutController::class, 'pemesan'])->name('pemesan');
Route::post('/pemesan', [CheckoutController::class, 'simpan'])->name('pemesan.simpan');
Route::get('/pembayaran/{va}', [CheckoutController::class, 'pembayaran'])->where('va', '[0-9]+')->name('pembayaran');
Route::get('/konfirmasi/{va}', [CheckoutController::class, 'konfirmasi'])->where('va', '[0-9]+')->name('konfirmasi');

// Midtrans: token Snap, polling status, dan webhook (webhook dikecualikan dari CSRF; keamanannya lewat signature_key)
Route::post('/pembayaran/{va}/snap-token', [MidtransController::class, 'token'])->where('va', '[0-9]+')->middleware('throttle:20,1')->name('pembayaran.snap');
Route::get('/pembayaran/{va}/status', [MidtransController::class, 'status'])->where('va', '[0-9]+')->middleware('throttle:30,1')->name('pembayaran.status');
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->withoutMiddleware([PreventRequestForgery::class, ValidateCsrfToken::class, VerifyCsrfToken::class])
    ->name('midtrans.notification');

Route::get('/simulasi-va', [VaSimulatorController::class, 'form'])->name('va.simulasi');
Route::post('/simulasi-va', [VaSimulatorController::class, 'bayar'])->name('va.bayar');

/* ===================== ADMIN / STAF ===================== */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Semua halaman di bawah ini: wajib login + role Resepsionis (Manajer selalu boleh)
    Route::middleware([StaffAuth::class, RequireRole::class . ':Resepsionis'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('reservasi', [ReservasiController::class, 'index'])->name('reservasi.index');
        Route::get('reservasi/tambah', [ReservasiController::class, 'create'])->name('reservasi.create');
        Route::post('reservasi', [ReservasiController::class, 'store'])->name('reservasi.store');
        Route::get('reservasi/{id}', [ReservasiController::class, 'show'])->whereNumber('id')->name('reservasi.show');
        Route::post('reservasi/{id}/lunas', [ReservasiController::class, 'lunas'])->whereNumber('id')->name('reservasi.lunas');
        Route::post('reservasi/{id}/batal', [ReservasiController::class, 'batal'])->whereNumber('id')->name('reservasi.batal');
        Route::post('reservasi/{id}/tiket', [ReservasiController::class, 'kirimTiket'])->whereNumber('id')->middleware('throttle:10,1')->name('reservasi.tiket');

        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::post('pembayaran/lunas', [PembayaranController::class, 'lunas'])->name('pembayaran.lunas');
        Route::post('pembayaran/batal', [PembayaranController::class, 'batal'])->name('pembayaran.batal');

        Route::get('checkout', [AdminCheckoutController::class, 'index'])->name('checkout');
        Route::post('checkout', [AdminCheckoutController::class, 'proses'])->name('checkout.proses');

        Route::get('housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping');
        Route::post('housekeeping', [HousekeepingController::class, 'update'])->name('housekeeping.update');
    });
});
