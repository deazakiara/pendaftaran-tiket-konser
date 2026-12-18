<?php

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the clickable venue map on the order page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('register.create'))->assertOk();

    $response->assertSee('data-venue', false)
        ->assertSee('PANGGUNG');

    foreach (array_keys(config('konser.tickets')) as $zone) {
        $response->assertSee('class="venue-zone" data-zone="'.$zone.'"', false);
    }
});

it('shows the venue map on the edit page too', function () {
    $user = User::factory()->create();
    $ticket = Registration::create([
        'user_id' => $user->id,
        'ticket_code' => 'GSF-VENUE1',
        'name' => 'Pemilik',
        'email' => 'pemilik@example.com',
        'phone' => '081234567890',
        'ticket_type' => 'vip',
        'quantity' => 1,
        'total_price' => 950000,
    ]);

    $this->actingAs($user)->get(route('tickets.edit', $ticket))
        ->assertOk()
        ->assertSee('data-venue', false)
        ->assertSee('class="venue-zone" data-zone="vip"', false);
});
