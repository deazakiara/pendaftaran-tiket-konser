<?php

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function liveTicket(User $owner, array $overrides = []): Registration
{
    return Registration::create(array_merge([
        'user_id' => $owner->id,
        'ticket_code' => 'GSF-'.strtoupper(substr(md5(uniqid('', true)), 0, 6)),
        'name' => 'Pemilik Tiket',
        'email' => 'pemilik@example.com',
        'phone' => '081234567890',
        'ticket_type' => 'festival',
        'quantity' => 1,
        'total_price' => 350000,
    ], $overrides));
}

it('blocks guests from the live endpoints', function () {
    $ticket = liveTicket(User::factory()->create());

    $this->getJson(route('live.stats'))->assertUnauthorized();
    $this->getJson(route('live.tickets'))->assertUnauthorized();
    $this->getJson(route('live.ticket', $ticket))->assertUnauthorized();
});

it('counts booked tickets per zone and the tickets of the current user', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    liveTicket($me, ['ticket_type' => 'festival', 'quantity' => 2]);
    liveTicket($other, ['ticket_type' => 'festival', 'quantity' => 3]);
    liveTicket($other, ['ticket_type' => 'vip', 'quantity' => 1, 'total_price' => 950000]);

    $this->actingAs($me)->getJson(route('live.stats'))
        ->assertOk()
        ->assertJson([
            'zones' => ['festival' => 5, 'tribune' => 0, 'vip' => 1],
            'total' => 6,
            'mine' => 1,
        ]);
});

it('returns only my tickets in the live list', function () {
    $me = User::factory()->create();
    $mine = liveTicket($me);
    $theirs = liveTicket(User::factory()->create());

    $response = $this->actingAs($me)->getJson(route('live.tickets'))->assertOk();

    expect($response->json('count'))->toBe(1)
        ->and($response->json('codes'))->toBe([$mine->ticket_code])
        ->and($response->json('html'))->toContain($mine->ticket_code)
        ->and($response->json('html'))->not->toContain($theirs->ticket_code);
});

it('answers 304 when nothing changed since the last check', function () {
    $me = User::factory()->create();
    liveTicket($me);

    $first = $this->actingAs($me)->getJson(route('live.stats'))->assertOk();
    $etag = $first->headers->get('ETag');
    expect($etag)->not->toBeEmpty();

    $this->actingAs($me)->getJson(route('live.stats'), ['If-None-Match' => $etag])->assertStatus(304);

    // ada tiket baru -> data berubah -> balasan lengkap lagi
    liveTicket(User::factory()->create(), ['quantity' => 4, 'total_price' => 1400000]);
    $this->actingAs($me)->getJson(route('live.stats'), ['If-None-Match' => $etag])
        ->assertOk()
        ->assertJsonPath('total', 5);
});

it('shows live details of my own ticket only', function () {
    $me = User::factory()->create();
    $mine = liveTicket($me, ['ticket_type' => 'vip', 'quantity' => 2, 'total_price' => 1900000]);
    $theirs = liveTicket(User::factory()->create());

    $this->actingAs($me)->getJson(route('live.ticket', $mine))
        ->assertOk()
        ->assertJson([
            'code' => $mine->ticket_code,
            'label' => 'VIP',
            'quantity' => 2,
            'total' => 'Rp 1.900.000',
            'email_sent' => false,
        ]);

    $this->actingAs($me)->getJson(route('live.ticket', $theirs))->assertForbidden();
});

it('answers 404 for a ticket that was deleted', function () {
    $me = User::factory()->create();
    $ticket = liveTicket($me);
    $url = route('live.ticket', $ticket);
    $ticket->delete();

    $this->actingAs($me)->getJson($url)->assertNotFound();
});

it('puts the live hooks on the pages', function () {
    $me = User::factory()->create();
    $ticket = liveTicket($me);

    $this->actingAs($me)->get(route('register.create'))
        ->assertOk()
        ->assertSee('data-live-stats', false)
        ->assertSee('data-live-zone="festival"', false)
        ->assertSee('js/konser-live.js', false);

    $this->actingAs($me)->get(route('tickets.index'))
        ->assertOk()
        ->assertSee('data-live-tickets', false)
        ->assertSee($ticket->ticket_code);

    $this->actingAs($me)->get(route('register.success', $ticket))
        ->assertOk()
        ->assertSee(route('live.ticket', $ticket), false);

    $this->actingAs($me)->get(route('tickets.edit', $ticket))
        ->assertOk()
        ->assertSee('data-live-mode="edit"', false);
});

it('does not load the live script for guests', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('js/konser-live.js', false);
});
