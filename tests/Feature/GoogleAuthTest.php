<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.google.client_id' => 'test-client-id.apps.googleusercontent.com',
        'services.google.client_secret' => 'test-secret',
        'services.google.redirect' => null,
    ]);
});

// Pura-pura jadi server Google: token + profil user
function fakeGoogle(array $profile = []): void
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'fake-token', 'token_type' => 'Bearer']),
        'openidconnect.googleapis.com/v1/userinfo' => Http::response(array_merge([
            'sub' => 'google-123',
            'email' => 'kiara@gmail.com',
            'email_verified' => true,
            'name' => 'Kiara Google',
        ], $profile)),
    ]);
}

// Mulai login Google, lalu kembalikan "state" yang disimpan di session
function startGoogleLogin($test): string
{
    $response = $test->get(route('auth.google'));
    $location = $response->headers->get('Location');

    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?');
    parse_str(parse_url($location, PHP_URL_QUERY), $query);

    expect($query['client_id'])->toBe('test-client-id.apps.googleusercontent.com')
        ->and($query['redirect_uri'])->toBe(route('auth.google.callback'))
        ->and($query['scope'])->toBe('openid email profile');

    return $query['state'];
}

it('shows the Google button on the login and sign up pages when configured', function () {
    $this->get(route('login'))->assertSee('href="'.route('auth.google').'"', false);
    $this->get(route('signup'))->assertSee('href="'.route('auth.google').'"', false);
});

it('hides the Google button when it is not configured', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('login'))->assertDontSee('href="'.route('auth.google').'"', false);
    $this->get(route('auth.google'))->assertRedirect(route('login'));
});

it('creates a verified account for a new Google user and logs in', function () {
    fakeGoogle();
    $state = startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => $state]))
        ->assertRedirect(route('register.create'));

    $user = User::where('email', 'kiara@gmail.com')->sole();
    expect($user->google_id)->toBe('google-123')
        ->and($user->name)->toBe('Kiara Google')
        ->and($user->email_verified_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    // Token ditukar dengan code + secret yang benar
    Http::assertSent(fn ($request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request['code'] === 'abc'
        && $request['client_secret'] === 'test-secret'
        && $request['grant_type'] === 'authorization_code');
});

it('logs in an existing account with the same email and links it to Google', function () {
    $existing = User::factory()->create(['email' => 'kiara@gmail.com', 'name' => 'Nama Lama']);
    fakeGoogle();
    $state = startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => $state]));

    expect(User::count())->toBe(1)
        ->and($existing->fresh()->google_id)->toBe('google-123')
        ->and($existing->fresh()->name)->toBe('Nama Lama');
    $this->assertAuthenticatedAs($existing);
});

it('rejects a callback with a wrong state', function () {
    fakeGoogle();
    startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => 'palsu']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');

    $this->assertGuest();
    Http::assertNothingSent();
});

it('handles the user cancelling on the Google page', function () {
    $state = startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['error' => 'access_denied', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
    $this->assertGuest();
});

it('rejects a Google account whose email is not verified', function () {
    fakeGoogle(['email_verified' => false]);
    $state = startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['code' => 'abc', 'state' => $state]))
        ->assertSessionHasErrors('google');

    $this->assertDatabaseMissing('users', ['email' => 'kiara@gmail.com']);
    $this->assertGuest();
});

it('shows an error when Google rejects the code', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
    $state = startGoogleLogin($this);

    $this->get(route('auth.google.callback', ['code' => 'basi', 'state' => $state]))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('google');
    $this->assertGuest();
});
