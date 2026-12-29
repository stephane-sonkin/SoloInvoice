<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\User;

// The numbers of the invoice list, from top to bottom.
const INVOICE_LIST_NUMBERS = "Array.from(document.querySelectorAll('[data-test=\"invoice-number\"]')).map((line) => line.textContent.trim())";

beforeEach(function (): void {
    $this->user = User::factory()->create(['business_name' => 'North Studio', 'default_payment_days' => 30]);
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
});

it('says that there is no invoice yet and offers to create one', function (): void {
    Invoice::factory()->create();

    $this->actingAs($this->user);

    visit(route('invoice.index'))
        ->assertSeeIn('@invoice-empty', 'No invoices yet')
        ->assertCount('@invoice-row', 0)
        ->click('@invoice-new')
        ->assertPathIs('/invoices/create')
        ->assertNoJavascriptErrors();
});

it('lists the invoices of the user only, newest first, with client, dates, total and status', function (): void {
    $globex = Client::factory()->for($this->user)->create(['name' => 'Globex']);

    // Numbers and issue dates go the other way round: the order is the order of creation.
    Invoice::factory()->paid()->for($this->user)->for($globex)->create([
        'number' => '2026-009', 'issued_on' => '2026-03-01', 'due_on' => '2026-03-31', 'subtotal' => 5000, 'created_at' => '2026-01-01 10:00:00',
    ]);
    Invoice::factory()->sent()->for($this->user)->for($this->client)->create([
        'number' => '2026-002', 'issued_on' => '2026-02-01', 'due_on' => '2026-03-03', 'subtotal' => 6000, 'created_at' => '2026-02-01 10:00:00',
    ]);
    // Same creation time as the previous one: the last one saved comes first.
    Invoice::factory()->for($this->user)->for($this->client)->create([
        'number' => '2026-001', 'issued_on' => '2026-01-15', 'due_on' => '2026-02-14', 'subtotal' => 187500, 'created_at' => '2026-02-01 10:00:00',
    ]);
    $foreign = Invoice::factory()->create(['number' => '2026-500']);

    $this->actingAs($this->user);

    $newest = '[data-test="invoice-row"]:has-text("2026-001")';

    $page = visit(route('invoice.index'))
        ->assertCount('@invoice-row', 3)
        ->assertSeeIn($newest, 'Acme Corp')
        ->assertSeeIn($newest, '$1,875.00')
        ->assertSeeIn($newest, 'Draft')
        ->assertSeeIn($newest, 'Issued Jan 15, 2026')
        ->assertSeeIn($newest, 'Due Feb 14, 2026')
        ->assertSeeIn('[data-test="invoice-row"]:has-text("2026-002")', 'Sent')
        ->assertSeeIn('[data-test="invoice-row"]:has-text("2026-009")', 'Paid')
        ->assertSeeIn('[data-test="invoice-row"]:has-text("2026-009")', 'Globex')
        ->assertDontSee('2026-500')
        ->assertDontSee($foreign->client->name)
        ->assertNoJavascriptErrors();

    expect($page->script(INVOICE_LIST_NUMBERS))->toBe(['2026-001', '2026-002', '2026-009']);
});

it('opens the invoice when its line is clicked', function (): void {
    $invoice = Invoice::factory()->cancelled()->for($this->user)->for($this->client)->create(['number' => '2026-007']);
    InvoiceLine::factory()->for($invoice)->create(['description' => 'Line of the seventh invoice.']);

    $this->actingAs($this->user);

    visit(route('invoice.index'))
        ->click('@invoice-link')
        ->assertPathIs('/invoices/2026-007')
        ->assertSeeIn('@invoice-title', 'Invoice 2026-007')
        ->assertSeeIn('@invoice-status', 'Cancelled')
        ->assertSee('Line of the seventh invoice.')
        ->assertMissing('@flash-success')
        ->click('@invoice-back')
        ->assertPathIs('/invoices')
        ->assertNoJavascriptErrors();
});

it('highlights the Invoices button on the invoice pages on a computer and on a phone', function (string $path): void {
    Invoice::factory()->for($this->user)->for($this->client)->create(['number' => '2026-001']);

    $this->actingAs($this->user);

    visit($path)
        ->on()->desktop()
        ->assertAttribute('@nav-invoices', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-invoices', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard', 'aria-current')
        ->assertAttributeMissing('@nav-clients', 'aria-current')
        ->assertAttributeMissing('@nav-projects', 'aria-current');

    visit($path)
        ->on()->mobile()
        ->click('@nav-toggle')
        ->assertAttribute('@nav-invoices-mobile', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-invoices-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-clients-mobile', 'aria-current')
        ->assertNoJavascriptErrors();
})->with([
    'invoice list' => ['/invoices'],
    'New invoice page' => ['/invoices/create'],
    'invoice page' => ['/invoices/2026-001'],
]);

it('goes to the invoice list from the Invoices button on a computer and on a phone', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->on()->desktop()
        ->assertAttributeMissing('@nav-invoices', 'aria-current')
        ->click('@nav-invoices')
        ->assertPathIs('/invoices')
        ->assertSee('What you have billed to your clients.');

    visit('/dashboard')
        ->on()->mobile()
        ->click('@nav-toggle')
        ->click('@nav-invoices-mobile')
        ->assertPathIs('/invoices')
        ->assertSee('What you have billed to your clients.')
        ->assertNoJavascriptErrors();
});

it('starts an invoice for the client from the client page', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-new-invoice')
        ->assertPathIs('/invoices/create')
        ->assertQueryStringHas('client', 'acme-corp')
        ->assertSeeIn('@invoice-client', 'Acme Corp')
        ->assertNoJavascriptErrors();
});
