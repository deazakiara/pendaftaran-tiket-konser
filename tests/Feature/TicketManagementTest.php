<?php

use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeTicket(User $owner, array $overrides = []): Registration
{
    return Registration::create(array_merge([
        'user_id' => $owner->id,
        'ticket_code' => 'GSF-'.strtoupper(substr(md5(uniqid()), 0, 6)),
        'name' => 'Pemilik Tiket',
        'email' => 'pemilik@example.com',
        'phone' => '081234567890',
        'ticket_type' => 'festival',
        'quantity' => 1,
        'total_price' => 350000,
    ], $overrides));
}

it('requires login for every ticket page', function () {
    $ticket = makeTicket(User::factory()->create());

    $this->get(route('register.create'))->assertRedirect(route('login'));
    $this->post(route('register.store'))->assertRedirect(route('login'));
    $this->get(route('tickets.index'))->assertRedirect(route('login'));
    $this->get(route('register.success', $ticket))->assertRedirect(route('login'));
    $this->get(route('tickets.edit', $ticket))->assertRedirect(route('login'));
    $this->put(route('tickets.update', $ticket))->assertRedirect(route('login'));
    $this->delete(route('tickets.destroy', $ticket))->assertRedirect(route('login'));
});

it('lists only the tickets of the logged-in user', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $mine = makeTicket($me);
    $theirs = makeTicket($other);

    $this->actingAs($me)->get(route('tickets.index'))
        ->assertOk()
        ->assertSee($mine->ticket_code)
        ->assertDontSee($theirs->ticket_code);
});

it('lets the owner update a ticket and recalculates the total', function () {
    $me = User::factory()->create();
    $ticket = makeTicket($me);

    $this->actingAs($me)->put(route('tickets.update', $ticket), [
        'name' => 'Nama Baru',
        'email' => 'baru@example.com',
        'phone' => '089999999999',
        'ticket_type' => 'vip',
        'quantity' => 2,
    ])->assertRedirect(route('tickets.index'))->assertSessionHasNoErrors();

    $ticket->refresh();
    expect($ticket->name)->toBe('Nama Baru')
        ->and($ticket->ticket_type)->toBe('vip')
        ->and($ticket->quantity)->toBe(2)
        ->and($ticket->total_price)->toBe(1900000);
});

it('validates the edit form', function () {
    $me = User::factory()->create();
    $ticket = makeTicket($me);

    $this->actingAs($me)->put(route('tickets.update', $ticket), [
        'name' => '',
        'email' => 'bukan-email',
        'phone' => 'abc',
        'ticket_type' => 'gratis',
        'quantity' => 99,
    ])->assertSessionHasErrors(['name', 'email', 'phone', 'ticket_type', 'quantity']);

    expect($ticket->fresh()->name)->toBe('Pemilik Tiket');
});

it('lets the owner delete a ticket', function () {
    $me = User::factory()->create();
    $ticket = makeTicket($me);

    $this->actingAs($me)->delete(route('tickets.destroy', $ticket))
        ->assertRedirect(route('tickets.index'));

    $this->assertDatabaseMissing('registrations', ['id' => $ticket->id]);
});

it('blocks other users from seeing, editing or deleting a ticket', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $ticket = makeTicket($owner);

    $this->actingAs($intruder)->get(route('register.success', $ticket))->assertForbidden();
    $this->actingAs($intruder)->get(route('tickets.edit', $ticket))->assertForbidden();
    $this->actingAs($intruder)->put(route('tickets.update', $ticket), [
        'name' => 'Dibajak',
        'email' => 'jahat@example.com',
        'phone' => '081234567890',
        'ticket_type' => 'festival',
        'quantity' => 1,
    ])->assertForbidden();
    $this->actingAs($intruder)->delete(route('tickets.destroy', $ticket))->assertForbidden();

    expect($ticket->fresh())->not->toBeNull()
        ->and($ticket->fresh()->name)->toBe('Pemilik Tiket');
});

it('shows the ticket form pre-filled with the account name and email', function () {
    $me = User::factory()->create(['name' => 'Kiara Konser', 'email' => 'kiara@example.com']);

    $this->actingAs($me)->get(route('register.create'))
        ->assertOk()
        ->assertSee('value="Kiara Konser"', false)
        ->assertSee('value="kiara@example.com"', false);
});

it('shows the ticket and edit pages to the owner', function () {
    $me = User::factory()->create();
    $ticket = makeTicket($me, ['name' => 'Nama Di Tiket']);

    $this->actingAs($me)->get(route('register.success', $ticket))
        ->assertOk()->assertSee($ticket->ticket_code);
    $this->actingAs($me)->get(route('tickets.edit', $ticket))
        ->assertOk()->assertSee('value="Nama Di Tiket"', false)->assertSee('Simpan perubahan');
});
