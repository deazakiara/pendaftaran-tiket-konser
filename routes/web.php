<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// ---------- Untuk tamu (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/daftar-akun', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/daftar-akun', [AuthController::class, 'signup'])->middleware('throttle:5,1')->name('signup.store');

    // Verifikasi email dengan kode 6 digit (hanya saat buat akun baru)
    Route::get('/daftar-akun/verifikasi', [AuthController::class, 'showVerify'])->name('signup.verify');
    Route::post('/daftar-akun/verifikasi', [AuthController::class, 'verify'])->middleware('throttle:10,1')->name('signup.verify.store');
    Route::post('/daftar-akun/kirim-ulang', [AuthController::class, 'resend'])->middleware('throttle:3,1')->name('signup.resend');

    // Masuk / daftar dengan Google
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    // throttle: maksimal 5 percobaan login per menit, mencegah tebak-tebakan password
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.store');
});

// ---------- Untuk yang sudah login ----------
// Tamu yang membuka halaman di bawah ini otomatis diarahkan ke /masuk.
Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');

    // Pesan tiket baru (Create)
    Route::get('/', [RegistrationController::class, 'create'])->name('register.create');
    Route::post('/daftar', [RegistrationController::class, 'store'])->name('register.store');

    // Lihat tiket (Read)
    Route::get('/tiket-saya', [RegistrationController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/{registration}', [RegistrationController::class, 'success'])->name('register.success');

    // Ubah tiket (Update)
    Route::get('/tiket/{registration}/edit', [RegistrationController::class, 'edit'])->name('tickets.edit');
    Route::put('/tiket/{registration}', [RegistrationController::class, 'update'])->name('tickets.update');

    // Batalkan tiket (Delete)
    Route::delete('/tiket/{registration}', [RegistrationController::class, 'destroy'])->name('tickets.destroy');

    // Data realtime (hanya baca), dipanggil browser tiap beberapa detik
    Route::middleware('throttle:150,1')->prefix('live')->name('live.')->group(function () {
        Route::get('/stats', [LiveController::class, 'stats'])->name('stats');
        Route::get('/tiket-saya', [LiveController::class, 'tickets'])->name('tickets');
        Route::get('/tiket/{registration}', [LiveController::class, 'ticket'])->name('ticket');
    });
});
