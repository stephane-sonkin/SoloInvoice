<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    $this->owner = User::factory()->create(['business_name' => 'Owner Studio', 'default_payment_days' => 30]);
    $this->client = Client::factory()->for($this->owner)->create(['name' => 'Owner Client']);
    $this->project = Project::factory()->for($this->owner)->for($this->client)->create(['name' => 'Owner Project', 'hourly_rate' => 7500]);
    $this->entry = TimeEntry::factory()->for($this->project)->create(['description' => 'Secret owner work']);
});

it('redirects a guest to the login page and saves nothing', function (string $method, string $url): void {
    Invoice::factory()->for($this->owner)->for($this->client)->create(['number' => '2026-001']);

    $data = $method === 'POST' ? [
        'client_id' => $this->client->id,
        'time_entries' => [$this->entry->id],
        'issued_on' => '2026-01-15',
        'due_on' => '2026-02-15',
    ] : [];

    $this->call($method, $url, $data)
        ->assertRedirect('/login')
        ->assertSessionMissing('success');

    expect(Invoice::count())->toBe(1)
        ->and(InvoiceLine::count())->toBe(0)
        ->and($this->entry->fresh()->invoice_line_id)->toBeNull();
})->with([
    'invoice list' => ['GET', '/invoices'],
    'New invoice page' => ['GET', '/invoices/create'],
    'saving an invoice' => ['POST', '/invoices'],
    'invoice page' => ['GET', '/invoices/2026-001'],
]);

it('sends a guest who opens an invoice in the browser to the login page', function (): void {
    Invoice::factory()->for($this->owner)->for($this->client)->create(['number' => '2026-001']);

    visit('/invoices/2026-001')
        ->assertPathIs('/login')
        ->assertDontSee('Owner Client');
});

it('gives a 404 for the invoice of another user and reveals nothing', function (): void {
    $invoice = Invoice::factory()->for($this->owner)->for($this->client)->create(['number' => '2026-001']);
    InvoiceLine::factory()->for($invoice)->create(['description' => 'Secret line']);
    $intruder = User::factory()->create(['business_name' => 'Intruder Studio']);

    $this->actingAs($intruder)
        ->get('/invoices/2026-001')
        ->assertNotFound()
        ->assertDontSee('Secret line')
        ->assertDontSee('Owner Client')
        ->assertDontSee('Owner Studio');

    $this->get('/invoices')
        ->assertOk()
        ->assertDontSee('2026-001')
        ->assertDontSee('Owner Client');
});

it('gives a 404 for a number that does not exist', function (string $url): void {
    Invoice::factory()->for($this->owner)->for($this->client)->create(['number' => '2026-001']);

    $this->actingAs($this->owner)->get($url)->assertNotFound();
})->with([
    'unknown number' => ['/invoices/2026-002'],
    'number followed by letters' => ['/invoices/2026-001abc'],
    'database id instead of the number' => ['/invoices/1'],
]);

it('lets only the owner of an invoice work with it', function (): void {
    $invoice = Invoice::factory()->for($this->owner)->for($this->client)->create();

    expect(Gate::forUser($this->owner)->allows('workWith', $invoice))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows('workWith', $invoice))->toBeFalse();
});

it('gives a 404 when the New invoice page asks for a client that is not one of the user', function (string $owner): void {
    $intruder = User::factory()->create(['business_name' => 'Intruder Studio', 'default_payment_days' => 30]);
    $slug = $owner === 'another user' ? $this->client->slug : 'does-not-exist';

    $this->actingAs($intruder)
        ->get(route('invoice.create', ['client' => $slug]))
        ->assertNotFound()
        ->assertDontSee('Owner Client')
        ->assertDontSee('Secret owner work');
})->with(['another user', 'nobody']);

it('asks to choose a client, without an error, when the client of the address is a list', function (): void {
    $this->actingAs($this->owner)
        ->get('/invoices/create?client[]=owner-client')
        ->assertOk()
        ->assertSee('data-test="invoice-client-form"', false)
        ->assertDontSee('data-test="invoice-form"', false)
        ->assertDontSee('Secret owner work');
});

it('does not offer the clients of other users', function (): void {
    Client::factory()->create(['name' => 'Foreign Client']);

    $this->actingAs($this->owner)
        ->get(route('invoice.create'))
        ->assertOk()
        ->assertSee('Owner Client')
        ->assertDontSee('Foreign Client');
});

it('shows HTML typed by the user as plain text on the New invoice page, the invoice and the list', function (): void {
    $business = '<script>window.hacked = 1</script> Studio';
    $clientName = '<img src=x onerror="window.hacked = 2"> Client';
    $company = '<script>window.hacked = 3</script> Company';
    $projectName = '<img src=x onerror="window.hacked = 4"> Project';
    $description = '<script>window.hacked = 5</script><img src=x onerror="window.hacked = 6">';

    $this->owner->update(['business_name' => $business, 'address' => '<script>window.hacked = 7</script>']);
    $this->client->update(['name' => $clientName, 'company' => $company, 'address' => '<script>window.hacked = 8</script>']);
    $this->project->update(['name' => $projectName]);
    $this->entry->update(['description' => $description]);

    $this->actingAs($this->owner);

    $create = route('invoice.create', ['client' => $this->client->slug]);

    $this->get(route('invoice.create'))
        ->assertOk()
        ->assertDontSee('<img src=x onerror=', false)
        ->assertSee($clientName);

    $this->get($create)
        ->assertOk()
        ->assertDontSee('<script>window.hacked', false)
        ->assertDontSee('<img src=x onerror=', false)
        ->assertSee($clientName)
        ->assertSee($projectName)
        ->assertSee($description);

    $page = visit($create)
        ->assertSeeIn('@invoice-client', $clientName)
        ->assertSeeIn('@invoice-time-entry', $projectName)
        ->assertSeeIn('@invoice-time-entry', $description)
        ->click('@invoice-select-all')
        ->assertScript('window.hacked === undefined')
        ->press('@invoice-submit')
        ->assertSee('Invoice created!')
        ->assertSeeIn('@invoice-from', $business)
        ->assertSeeIn('@invoice-to', $clientName)
        ->assertSeeIn('@invoice-to', $company)
        ->assertSeeIn('@invoice-line', $description)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    $invoice = Invoice::firstOrFail();

    foreach ([route('invoice.show', $invoice), route('invoice.index')] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('<script>window.hacked', false)
            ->assertDontSee('<img src=x onerror=', false)
            ->assertSee($clientName);
    }

    $page->click('@invoice-back')
        ->assertSeeIn('@invoice-client-name', $clientName)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});
