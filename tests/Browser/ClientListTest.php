<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('lists the clients of the user from the newest to the oldest', function (): void {
    Client::factory()->for($this->user)->create(['name' => 'Oldest Client', 'created_at' => now()->subDays(3)]);
    Client::factory()->for($this->user)->create(['name' => 'Newest Client', 'created_at' => now()->subDay()]);
    Client::factory()->for($this->user)->create(['name' => 'Middle Client', 'created_at' => now()->subDays(2)]);

    $this->actingAs($this->user);

    $page = visit('/clients')
        ->assertCount('@client-card', 3)
        ->assertMissing('@client-empty');

    $names = $page->script("Array.from(document.querySelectorAll('[data-test=\"client-card\"] h2')).map((title) => title.textContent.trim())");

    expect($names)->toBe(['Newest Client', 'Middle Client', 'Oldest Client']);
});

it('shows only the clients of the logged in user', function (): void {
    Client::factory()->for($this->user)->create(['name' => 'My Client']);
    Client::factory()->create(['name' => 'Someone Elses Client', 'email' => 'secret@example.org']);

    $this->actingAs($this->user);

    visit('/clients')
        ->assertCount('@client-card', 1)
        ->assertSee('My Client')
        ->assertDontSee('Someone Elses Client')
        ->assertDontSee('secret@example.org');
});

it('shows the name, the company and the email on each card', function (): void {
    Client::factory()->for($this->user)->create([
        'name' => 'Jane Doe',
        'company' => 'Acme Inc.',
        'email' => 'jane@example.com',
    ]);

    $this->actingAs($this->user);

    visit('/clients')
        ->assertSeeIn('@client-card', 'Jane Doe')
        ->assertSeeIn('@client-card', 'Acme Inc.')
        ->assertSeeIn('@client-card', 'jane@example.com');
});

it('shows a message when the user has no client yet', function (): void {
    Client::factory()->create();

    $this->actingAs($this->user);

    visit('/clients')
        ->assertSee('No clients yet')
        ->assertVisible('@client-empty')
        ->assertMissing('@client-card')
        ->assertVisible('@client-new');
});

it('opens the page of a client when its card is clicked', function (): void {
    $client = Client::factory()->for($this->user)->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

    $this->actingAs($this->user);

    visit('/clients')
        ->click('@client-card')
        ->assertPathIs('/clients/'.$client->slug)
        ->assertSeeIn('@client-details', 'jane@example.com')
        ->click('@client-back')
        ->assertPathIs('/clients');
});

it('reaches the client list from the menu', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->click('@nav-clients')
        ->assertPathIs('/clients')
        ->assertSee('The people and companies you work for.');
});

it('shows all the details of a client and hides the empty optional ones', function (): void {
    $full = Client::factory()->for($this->user)->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'company' => 'Acme Inc.',
        'phone' => '506-555-0100',
        'address' => '1 Main Street',
        'notes' => 'Pays fast.',
    ]);
    $minimal = Client::factory()->for($this->user)->create([
        'company' => null,
        'phone' => null,
        'address' => null,
        'notes' => null,
    ]);

    $this->actingAs($this->user);

    visit(route('client.show', $full))
        ->assertSee('Jane Doe')
        ->assertSeeIn('@client-email', 'jane@example.com')
        ->assertSeeIn('@client-company', 'Acme Inc.')
        ->assertSeeIn('@client-phone', '506-555-0100')
        ->assertSeeIn('@client-address', '1 Main Street')
        ->assertSeeIn('@client-notes', 'Pays fast.');

    visit(route('client.show', $minimal))
        ->assertVisible('@client-email')
        ->assertMissing('@client-company')
        ->assertMissing('@client-phone')
        ->assertMissing('@client-address')
        ->assertMissing('@client-notes');
});

it('shows HTML in a client as plain text in the list and on the client page', function (): void {
    $client = Client::factory()->for($this->user)->create([
        'name' => '<script>window.hacked = 1</script>',
        'company' => '<b>Bold Company</b>',
        'notes' => '<img src=x onerror="window.hacked = 1">',
    ]);

    $this->actingAs($this->user);

    $this->get('/clients')
        ->assertOk()
        ->assertDontSee('<script>window.hacked = 1</script>', false)
        ->assertDontSee('<b>Bold Company</b>', false)
        ->assertSee('&lt;script&gt;window.hacked = 1&lt;/script&gt;', false)
        ->assertSee('&lt;b&gt;Bold Company&lt;/b&gt;', false);

    $this->get(route('client.show', $client))
        ->assertOk()
        ->assertDontSee('<script>window.hacked = 1</script>', false)
        ->assertDontSee('<img src=x', false)
        ->assertSee('&lt;img src=x onerror=&quot;window.hacked = 1&quot;&gt;', false);

    visit('/clients')
        ->assertSeeIn('@client-card', '<b>Bold Company</b>')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    visit(route('client.show', $client))
        ->assertSeeIn('@client-notes', '<img src=x onerror="window.hacked = 1">')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});
