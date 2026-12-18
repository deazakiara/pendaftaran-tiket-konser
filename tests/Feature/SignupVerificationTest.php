<?php

use App\Mail\VerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

// Isi form daftar akun, lalu kembalikan kode yang "terkirim" lewat email palsu (Mail::fake)
function startSignup($test, string $email = 'kiara@example.com'): string
{
    $test->post(route('signup.store'), [
        'name' => 'Kiara',
        'email' => $email,
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ])->assertRedirect(route('signup.verify'));

    $code = null;
    Mail::assertSent(VerificationCode::class, function (VerificationCode $mail) use (&$code, $email) {
        $code = $mail->code;

        return $mail->hasTo($email);
    });

    return $code;
}

it('emails a 6 digit code and does not create the account yet', function () {
    Mail::fake();

    $code = startSignup($this);

    expect($code)->toMatch('/^\d{6}$/');
    $this->assertDatabaseMissing('users', ['email' => 'kiara@example.com']);
    $this->assertGuest();

    $this->get(route('signup.verify'))->assertOk()->assertSee('kiara@example.com');
});

it('creates a verified account and logs in with the right code', function () {
    Mail::fake();
    $code = startSignup($this);

    $this->post(route('signup.verify.store'), ['code' => $code])
        ->assertRedirect(route('register.create'));

    $user = User::where('email', 'kiara@example.com')->sole();
    expect($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('Rahasia123!', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong code and counts the attempts', function () {
    Mail::fake();
    $code = startSignup($this);
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->from(route('signup.verify'))->post(route('signup.verify.store'), ['code' => $wrong])
        ->assertRedirect(route('signup.verify'))
        ->assertSessionHasErrors(['code' => 'Kode salah. Sisa percobaan: 4.']);

    $this->assertDatabaseMissing('users', ['email' => 'kiara@example.com']);
    $this->assertGuest();
});

it('cancels the sign up after too many wrong codes', function () {
    Mail::fake();
    $code = startSignup($this);
    $wrong = $code === '000000' ? '111111' : '000000';

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('signup.verify.store'), ['code' => $wrong]);
    }

    // Kode benar pun sudah tidak diterima
    $this->post(route('signup.verify.store'), ['code' => $code])->assertRedirect(route('signup'));
    $this->assertDatabaseMissing('users', ['email' => 'kiara@example.com']);
});

it('rejects an expired code', function () {
    Mail::fake();
    $code = startSignup($this);

    $this->travel(11)->minutes();

    $this->post(route('signup.verify.store'), ['code' => $code])
        ->assertSessionHasErrors('code');
    $this->assertDatabaseMissing('users', ['email' => 'kiara@example.com']);
});

it('resends a new code only after the waiting time', function () {
    Mail::fake();
    startSignup($this);

    $this->from(route('signup.verify'))->post(route('signup.resend'))
        ->assertSessionHasErrors('code');
    Mail::assertSentTimes(VerificationCode::class, 1);

    $this->travel(61)->seconds();

    $this->from(route('signup.verify'))->post(route('signup.resend'))
        ->assertSessionHasNoErrors();
    Mail::assertSentTimes(VerificationCode::class, 2);
});

it('sends guests without a pending sign up back to the form', function () {
    $this->get(route('signup.verify'))->assertRedirect(route('signup'));
    $this->post(route('signup.verify.store'), ['code' => '123456'])->assertRedirect(route('signup'));
});

it('keeps the form input when the code email cannot be sent', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP mati'));

    $this->from(route('signup'))->post(route('signup.store'), [
        'name' => 'Kiara',
        'email' => 'kiara@example.com',
        'password' => 'Rahasia123!',
        'password_confirmation' => 'Rahasia123!',
    ])->assertRedirect(route('signup'))
        ->assertSessionHasErrors('email')
        ->assertSessionHasInput('name', 'Kiara');

    $this->assertDatabaseMissing('users', ['email' => 'kiara@example.com']);
});

it('does not ask for a code when logging in', function () {
    Mail::fake();
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'rahasia123'])
        ->assertRedirect(route('register.create'));

    $this->assertAuthenticatedAs($user);
    Mail::assertNothingSent();
});

it('shows the password strength meter on the sign up page', function () {
    $this->get(route('signup'))
        ->assertOk()
        ->assertSee('id="password-strength"', false)
        ->assertSee('Kekuatan password', false);
});
