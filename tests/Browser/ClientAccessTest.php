<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

beforeEach(function (): void {
    $this->owner = User::factory()->create();

    $this->client = Client::factory()->for($this->owner)->create([
        'name' => 'Owner Client',
        'email' => 'owner@example.com',
    ]);

    $this->validData = [
        'name' => 'Hijacked',
        'email' => 'hijacked@example.com',
    ];
});

it('redirects a guest to the login page and changes nothing', function (string $method, string $route, bool $forClient, bool $withData): void {
    $url = $forClient ? route($route, $this->client) : route($route);

    $this->call($method, $url, $withData ? $this->validData : [])
        ->assertRedirect('/login');

    expect(Client::count())->toBe(1)
        ->and($this->client->fresh())
        ->name->toBe('Owner Client')
        ->email->toBe('owner@example.com');
})->with([
    'list' => ['GET', 'client.index', false, false],
    'create' => ['POST', 'client.store', false, true],
    'show' => ['GET', 'client.show', true, false],
    'update' => ['PATCH', 'client.update', true, true],
    'delete' => ['DELETE', 'client.destroy', true, false],
]);

it('sends a guest who visits the client list in the browser to the login page', function (): void {
    visit('/clients')->assertPathIs('/login');
    visit('/clients/'.$this->client->id)->assertPathIs('/login');
});

it('forbids a user to see, update or delete the client of another user', function (string $method, string $route, bool $withData): void {
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->call($method, route($route, $this->client), $withData ? $this->validData : [])
        ->assertForbidden();

    expect(Client::count())->toBe(1)
        ->and($this->client->fresh())
        ->user_id->toBe($this->owner->id)
        ->name->toBe('Owner Client')
        ->email->toBe('owner@example.com');
})->with([
    'show' => ['GET', 'client.show', false],
    'update with valid data' => ['PATCH', 'client.update', true],
    'delete' => ['DELETE', 'client.destroy', false],
]);

it('does not show the details of a client of another user in the browser', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/clients/'.$this->client->id)
        ->assertDontSee('Owner Client')
        ->assertDontSee('owner@example.com');
});

it('creates the client for the logged in user even when another user id is sent', function (): void {
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->post(route('client.store'), [...$this->validData, 'user_id' => $this->owner->id])
        ->assertRedirect(route('client.index'));

    expect($intruder->clients()->count())->toBe(1)
        ->and($this->owner->clients()->count())->toBe(1)
        ->and($this->owner->clients()->firstOrFail()->name)->toBe('Owner Client');
});
