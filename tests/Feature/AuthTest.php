<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('lets a visitor create an account and logs them in', function () {
    $response = $this->post(route('signup.store'), [
        'name' => 'Kiara',
        'email' => 'kiara@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertRedirect(route('register.create'));
    $this->assertAuthenticated();

    $user = User::where('email', 'kiara@example.com')->sole();
    expect($user->password)->not->toBe('rahasia123')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue();
});

it('rejects a sign up with an email that already has an account', function () {
    User::factory()->create(['email' => 'kiara@example.com']);

    $this->from(route('signup'))->post(route('signup.store'), [
        'name' => 'Kiara',
        'email' => 'kiara@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ])->assertRedirect(route('signup'))->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('rejects a sign up when the passwords do not match', function () {
    $this->post(route('signup.store'), [
        'name' => 'Kiara',
        'email' => 'kiara@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'beda12345',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
});

it('logs in with the right password', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'rahasia123',
    ])->assertRedirect(route('register.create'));

    $this->assertAuthenticatedAs($user);
});

it('does not log in with a wrong password', function () {
    $user = User::factory()->create(['password' => 'rahasia123']);

    $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'salah-password',
    ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('logs the user out', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

it('sends logged-in users away from the login and sign up pages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect();
    $this->actingAs($user)->get(route('signup'))->assertRedirect();
});
