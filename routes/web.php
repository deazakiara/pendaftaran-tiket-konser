<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// ---------- Untuk tamu (belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/daftar-akun', [AuthController::class, 'showSignup'])->name('signup');
    Route::post('/daftar-akun', [AuthController::class, 'signup'])->name('signup.store');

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
});
