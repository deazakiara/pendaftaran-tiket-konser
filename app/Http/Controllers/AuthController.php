<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

// Mengurus akun: daftar akun (sign up), masuk (login), dan keluar (logout).
class AuthController extends Controller
{
    // GET /daftar-akun -> halaman form buat akun
    public function showSignup()
    {
        return view('auth.signup');
    }

    // POST /daftar-akun -> simpan akun baru lalu langsung login
    public function signup(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar, contoh: nama@gmail.com',
            'email.unique' => 'Email ini sudah punya akun. Silakan masuk.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        // Password otomatis di-hash oleh model User (cast 'hashed'),
        // jadi yang tersimpan di database bukan password aslinya.
        $user = User::create($data);

        Auth::login($user);
        $request->session()->regenerate(); // cegah session fixation

        return redirect()->route('register.create')
            ->with('status', 'Akun berhasil dibuat. Selamat datang, '.$user->name.'!');
    }

    // GET /masuk -> halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // POST /masuk -> cek email + password
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // Kembali ke halaman yang tadi mau dibuka, atau ke form pesan tiket
        return redirect()->intended(route('register.create'));
    }

    // POST /keluar -> logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Kamu sudah keluar.');
    }
}
