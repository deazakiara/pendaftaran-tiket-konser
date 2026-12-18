<?php

namespace App\Http\Controllers;

use App\Mail\VerificationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;

// Mengurus akun: daftar akun (sign up + kode verifikasi email),
// masuk (login), dan keluar (logout).
//
// Alur daftar akun:
//   1. User isi form  -> data disimpan SEMENTARA di session, kode 6 digit dikirim ke email
//   2. User isi kode  -> kalau benar, baru akun dibuat di database dan user langsung login
// Jadi akun yang emailnya belum terbukti miliknya tidak pernah masuk database.
// Login biasa tidak pakai kode.
class AuthController extends Controller
{
    private const CODE_MINUTES = 10;   // kode berlaku 10 menit
    private const MAX_ATTEMPTS = 5;    // maksimal 5 kali salah kode
    private const RESEND_SECONDS = 60; // jeda minimal kirim ulang kode

    // GET /daftar-akun -> halaman form buat akun
    public function showSignup()
    {
        return view('auth.signup');
    }

    // POST /daftar-akun -> cek isian, lalu kirim kode verifikasi ke email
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

        // Password langsung di-hash, jadi yang tersimpan di session pun bukan password aslinya
        $pending = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ];

        if (! $this->sendNewCode($request, $pending)) {
            return back()->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['email' => 'Kode verifikasi gagal dikirim ke email ini. Coba lagi beberapa saat lagi.']);
        }

        return redirect()->route('signup.verify');
    }

    // GET /daftar-akun/verifikasi -> halaman isi kode
    public function showVerify(Request $request)
    {
        $pending = $request->session()->get('pending_signup');

        if (! $pending) {
            return redirect()->route('signup');
        }

        return view('auth.verify', [
            'email' => $pending['email'],
            'minutes' => self::CODE_MINUTES,
        ]);
    }

    // POST /daftar-akun/verifikasi -> cek kode, kalau benar buat akun
    public function verify(Request $request)
    {
        $pending = $request->session()->get('pending_signup');

        if (! $pending) {
            return redirect()->route('signup')
                ->with('status', 'Sesi pendaftaran sudah berakhir. Silakan isi form lagi.');
        }

        $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi berupa 6 angka.',
        ]);

        if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
            $request->session()->forget('pending_signup');

            return redirect()->route('signup')
                ->with('status', 'Terlalu banyak kode salah. Silakan daftar ulang.');
        }

        if (now()->timestamp > $pending['expires_at']) {
            return back()->withErrors(['code' => 'Kode sudah kedaluwarsa. Klik "Kirim ulang kode".']);
        }

        if (! Hash::check($request->input('code'), $pending['code'])) {
            $pending['attempts']++;
            $request->session()->put('pending_signup', $pending);
            $left = self::MAX_ATTEMPTS - $pending['attempts'];

            return back()->withErrors(['code' => "Kode salah. Sisa percobaan: {$left}."]);
        }

        // Jaga-jaga: email bisa saja sudah dipakai orang lain selama menunggu kode
        if (User::where('email', $pending['email'])->exists()) {
            $request->session()->forget('pending_signup');

            return redirect()->route('login')
                ->with('status', 'Email ini sudah punya akun. Silakan masuk.');
        }

        // Kode benar: baru sekarang akun dibuat, dan ditandai sudah terverifikasi
        $user = new User;
        $user->forceFill([
            'name' => $pending['name'],
            'email' => $pending['email'],
            'password' => $pending['password'], // sudah berupa hash
            'email_verified_at' => now(),
        ])->save();

        $request->session()->forget('pending_signup');
        Auth::login($user);
        $request->session()->regenerate(); // cegah session fixation

        return redirect()->route('register.create')
            ->with('status', 'Email terverifikasi. Selamat datang, '.$user->name.'!');
    }

    // POST /daftar-akun/kirim-ulang -> kirim kode baru
    public function resend(Request $request)
    {
        $pending = $request->session()->get('pending_signup');

        if (! $pending) {
            return redirect()->route('signup');
        }

        $wait = self::RESEND_SECONDS - (now()->timestamp - $pending['sent_at']);
        if ($wait > 0) {
            return back()->withErrors(['code' => "Tunggu {$wait} detik sebelum kirim ulang kode."]);
        }

        if (! $this->sendNewCode($request, $pending)) {
            return back()->withErrors(['code' => 'Kode gagal dikirim. Coba lagi beberapa saat lagi.']);
        }

        return back()->with('status', 'Kode baru sudah dikirim ke '.$pending['email'].'.');
    }

    // GET /masuk -> halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // POST /masuk -> cek email + password (tanpa kode verifikasi)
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

    // Buat kode 6 digit baru, simpan hash-nya di session, lalu kirim ke email.
    // Mengembalikan false kalau email gagal terkirim.
    private function sendNewCode(Request $request, array $pending): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            Mail::to($pending['email'])->send(
                new VerificationCode($pending['name'], $code, self::CODE_MINUTES)
            );
        } catch (\Throwable $e) {
            report($e); // detail error dicatat di storage/logs/laravel.log

            return false;
        }

        $request->session()->put('pending_signup', array_merge($pending, [
            'code' => Hash::make($code), // kode asli tidak disimpan
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->timestamp,
            'sent_at' => now()->timestamp,
            'attempts' => 0,
        ]));

        return true;
    }
}
