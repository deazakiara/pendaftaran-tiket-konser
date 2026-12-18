<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

// Masuk / daftar dengan akun Google (OAuth 2.0 / OpenID Connect).
//
// Alurnya:
//   1. User klik "Lanjutkan dengan Google" -> diarahkan ke halaman login Google
//   2. Setelah user setuju, Google mengembalikan user ke /auth/google/callback
//      dengan membawa "code" sekali pakai
//   3. Web menukar code itu dengan access token, lalu mengambil nama + email user
//   4. Kalau emailnya sudah punya akun -> langsung login.
//      Kalau belum -> akun baru dibuat (tanpa kode verifikasi, karena email
//      sudah diverifikasi oleh Google).
class GoogleAuthController extends Controller
{
    private const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    // GET /auth/google -> lempar user ke halaman login Google
    public function redirect(Request $request)
    {
        if (! $this->configured()) {
            return redirect()->route('login')
                ->with('status', 'Login dengan Google belum diaktifkan.');
        }

        // "state" acak untuk mencegah serangan CSRF di alur OAuth
        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away(self::AUTH_URL.'?'.$query);
    }

    // GET /auth/google/callback -> Google mengembalikan user ke sini
    public function callback(Request $request)
    {
        $expectedState = $request->session()->pull('google_oauth_state');

        // User menekan "Batal" di halaman Google, atau state tidak cocok
        if ($request->filled('error') || ! $expectedState
            || ! hash_equals($expectedState, (string) $request->query('state'))) {
            return $this->fail('Login dengan Google dibatalkan atau kedaluwarsa. Silakan coba lagi.');
        }

        if (! $request->filled('code') || ! $this->configured()) {
            return $this->fail('Login dengan Google gagal. Silakan coba lagi.');
        }

        // Tukar "code" dengan access token
        $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
            'code' => $request->query('code'),
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if ($token->failed() || ! $token->json('access_token')) {
            report(new \RuntimeException('Google token exchange failed: '.$token->body()));

            return $this->fail('Login dengan Google gagal. Silakan coba lagi.');
        }

        // Ambil profil user: sub (ID Google), email, nama
        $profile = Http::withToken($token->json('access_token'))->timeout(15)->get(self::USERINFO_URL);

        if ($profile->failed() || ! $profile->json('sub') || ! $profile->json('email')) {
            report(new \RuntimeException('Google userinfo failed: '.$profile->body()));

            return $this->fail('Tidak bisa membaca data akun Google. Silakan coba lagi.');
        }

        if ($profile->json('email_verified') !== true) {
            return $this->fail('Email akun Google ini belum terverifikasi.');
        }

        $user = $this->findOrCreateUser(
            googleId: (string) $profile->json('sub'),
            email: strtolower($profile->json('email')),
            name: $profile->json('name') ?: Str::before($profile->json('email'), '@'),
        );

        Auth::login($user);
        $request->session()->regenerate(); // cegah session fixation

        return redirect()->intended(route('register.create'))
            ->with('status', 'Berhasil masuk dengan Google. Halo, '.$user->name.'!');
    }

    private function findOrCreateUser(string $googleId, string $email, string $name): User
    {
        // 1. Pernah login dengan Google sebelumnya
        $user = User::where('google_id', $googleId)->first();
        if ($user) {
            return $user;
        }

        // 2. Sudah punya akun dengan email yang sama -> sambungkan ke Google
        $user = User::where('email', $email)->first();
        if ($user) {
            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            return $user;
        }

        // 3. Belum punya akun -> buat akun baru.
        //    Password diisi acak karena user ini masuk lewat Google.
        $user = new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'google_id' => $googleId,
            'password' => Hash::make(Str::random(40)),
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    // Alamat callback harus sama persis dengan yang didaftarkan di Google Cloud Console
    private function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('auth.google.callback');
    }

    private function fail(string $message)
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
