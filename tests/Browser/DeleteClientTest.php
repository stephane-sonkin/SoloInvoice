<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();

    $this->client = Client::factory()->for($this->user)->create(['name' => 'Client To Delete']);
});

it('asks for a confirmation before deleting and deletes only that client', function (): void {
    $keptClient = Client::factory()->for($this->user)->create(['name' => 'Client To Keep']);
    $otherUserClient = Client::factory()->create(['name' => 'Other User Client']);

    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->assertMissing('@modal-delete-client')
        ->click('@client-delete')
        ->assertVisible('@modal-delete-client')
        ->assertSeeIn('@modal-delete-client', 'Client To Delete')
        ->click('@client-delete-confirm')
        ->assertPathIs('/clients')
        ->assertSee('Client deleted!')
        ->assertSeeIn('@client-card', 'Client To Keep')
        ->assertDontSee('Client To Delete')
        ->assertNoJavascriptErrors();

    expect(Client::find($this->client->id))->toBeNull()
        ->and(Client::find($keptClient->id))->not->toBeNull()
        ->and(Client::find($otherUserClient->id))->not->toBeNull()
        ->and(Client::count())->toBe(2);
});

it('shows the empty list message after the last client is deleted', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->click('@client-delete-confirm')
        ->assertPathIs('/clients')
        ->assertSee('Client deleted!')
        ->assertSee('No clients yet');

    expect(Client::count())->toBe(0);
});

it('deletes nothing when the confirmation is cancelled', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->assertVisible('@modal-delete-client')
        ->click('@client-delete-cancel')
        ->assertMissing('@modal-delete-client')
        ->assertPathIs('/clients/'.$this->client->slug)
        ->assertSeeIn('@client-details', $this->client->email);

    expect(Client::find($this->client->id))->not->toBeNull();
});

it('closes the confirmation with the close button and with the Escape key without deleting', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->assertVisible('@modal-delete-client')
        ->click('@modal-close-delete-client')
        ->assertMissing('@modal-delete-client')
        ->click('@client-delete')
        ->assertVisible('@modal-delete-client')
        ->keys('@client-delete-cancel', 'Escape')
        ->assertMissing('@modal-delete-client');

    expect(Client::find($this->client->id))->not->toBeNull();
});

it('shows the name of a client containing HTML as plain text in the confirmation', function (): void {
    $this->client->update(['name' => '<script>window.hacked = 1</script>']);

    $this->actingAs($this->user)
        ->get(route('client.show', $this->client))
        ->assertOk()
        ->assertDontSee('<script>window.hacked = 1</script>', false)
        ->assertSee('&lt;script&gt;window.hacked = 1&lt;/script&gt;', false);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->assertSeeIn('@modal-delete-client', '<script>window.hacked = 1</script>')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});
