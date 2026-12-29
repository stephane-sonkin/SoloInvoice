<?php

declare(strict_types=1);

use App\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\Date;

// The descriptions of the lines of the invoice page, from top to bottom.
const CREATE_INVOICE_LINES = "Array.from(document.querySelectorAll('[data-test=\"invoice-line\"] p')).map((line) => line.textContent.trim())";

/**
 * Logs time on a project for one of the invoice tests.
 */
function timeToInvoice(Project $project, int $minutes, string $description, string $workedOn = '2026-06-01'): TimeEntry
{
    return TimeEntry::factory()->for($project)->create([
        'minutes' => $minutes,
        'description' => $description,
        'worked_on' => $workedOn,
    ]);
}

/**
 * What the "New invoice" form sends for these time entries, with the given changes.
 *
 * @param  array<int, TimeEntry>  $entries
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function newInvoiceData(Client $client, array $entries, array $changes = []): array
{
    return [
        'client_id' => (string) $client->id,
        'time_entries' => array_map(fn (TimeEntry $entry): string => (string) $entry->id, $entries),
        'issued_on' => today()->toDateString(),
        'due_on' => today()->addDays(30)->toDateString(),
        ...$changes,
    ];
}

/**
 * The stored values of every invoice and line, to prove that nothing changed.
 *
 * @return array<int, array<int, array<string, mixed>>>
 */
function storedInvoices(): array
{
    return [
        Invoice::query()->orderBy('id')->get()->map->getAttributes()->all(),
        InvoiceLine::query()->orderBy('id')->get()->map->getAttributes()->all(),
    ];
}

beforeEach(function (): void {
    $this->user = User::factory()->create([
        'business_name' => 'North Studio',
        'tax_number' => '123456789 RT0001',
        'default_hourly_rate' => 6000,
        'default_payment_days' => 30,
    ]);
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create([
        'name' => 'Website Redesign',
        'hourly_rate' => 7500,
    ]);
});

/*
 * The browser tests freeze the date far after the real one (the session cookie must not expire).
 */
it('creates a draft invoice in the browser, from the list to the invoice page, with live totals', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));

    $support = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Support', 'hourly_rate' => null]);
    $design = timeToInvoice($this->project, 50, 'Designed the home page.', '2099-06-10');
    $form = timeToInvoice($support, 90, 'Fixed the contact form.', '2099-06-02');
    $kept = timeToInvoice($this->project, 120, 'Not billed yet.', '2099-06-05');

    $this->actingAs($this->user);

    $page = visit(route('invoice.index'))
        ->click('@invoice-new')
        ->assertPathIs('/invoices/create')
        ->select('client', 'acme-corp')
        ->click('@invoice-client-submit')
        ->assertQueryStringHas('client', 'acme-corp')
        ->assertSeeIn('@invoice-client', 'Acme Corp')
        ->assertCount('@invoice-time-entry', 3)
        ->assertValue('#issued_on', '2099-06-15')
        ->assertValue('#due_on', '2099-07-15')
        ->assertSeeIn('@invoice-subtotal', '$0.00')
        ->assertSeeIn('@invoice-total', '$0.00')
        ->check('#time-entry-'.$design->id)
        ->assertSeeIn('@invoice-subtotal', '$62.25')
        ->check('#time-entry-'.$form->id)
        ->assertSeeIn('@invoice-subtotal', '$152.25')
        ->assertSeeIn('@invoice-tax', 'HST (15%)')
        ->assertSeeIn('@invoice-tax', '$22.84')
        ->assertSeeIn('@invoice-total', '$175.09')
        ->click('@invoice-select-all')
        ->assertChecked('#time-entry-'.$kept->id)
        ->assertSeeIn('@invoice-subtotal', '$302.25')
        ->assertSeeIn('@invoice-tax', '$45.34')
        ->assertSeeIn('@invoice-total', '$347.59')
        ->click('@invoice-clear')
        ->assertNotChecked('#time-entry-'.$design->id)
        ->assertNotChecked('#time-entry-'.$form->id)
        ->assertNotChecked('#time-entry-'.$kept->id)
        ->assertSeeIn('@invoice-total', '$0.00')
        ->check('#time-entry-'.$design->id)
        ->check('#time-entry-'.$form->id)
        ->press('@invoice-submit')
        ->assertPathIs('/invoices/2099-001')
        ->assertSeeIn('@flash-success', 'Invoice created!')
        ->assertSeeIn('@invoice-title', 'Invoice 2099-001')
        ->assertSeeIn('@invoice-status', 'Draft')
        ->assertSeeIn('@invoice-from', 'North Studio')
        ->assertSeeIn('@invoice-tax-number', '123456789 RT0001')
        ->assertSeeIn('@invoice-to', 'Acme Corp')
        ->assertSeeIn('@invoice-issued-on', 'Jun 15, 2099')
        ->assertSeeIn('@invoice-due-on', 'Jul 15, 2099')
        ->assertCount('@invoice-line', 2)
        ->assertSeeIn('@invoice-lines', '0.83')
        ->assertSeeIn('@invoice-lines', '$75.00')
        ->assertSeeIn('@invoice-lines', '1.50')
        ->assertSeeIn('@invoice-lines', '$60.00')
        ->assertDontSee('Not billed yet.')
        ->assertSeeIn('@invoice-subtotal', '$152.25')
        ->assertSeeIn('@invoice-tax', '$22.84')
        ->assertSeeIn('@invoice-total', '$175.09')
        ->assertNoJavascriptErrors();

    // Oldest work first.
    expect($page->script(CREATE_INVOICE_LINES))->toBe(['Fixed the contact form.', 'Designed the home page.']);

    expect(Invoice::count())->toBe(1)
        ->and(InvoiceLine::count())->toBe(2);

    $invoice = Invoice::firstOrFail();

    expect($invoice)
        ->user_id->toBe($this->user->id)
        ->client_id->toBe($this->client->id)
        ->number->toBe('2099-001')
        ->status->toBe(InvoiceStatus::Draft)
        ->subtotal->toBe(15225)
        ->tax_rate->toBe(15)
        ->tax->toBe(2284)
        ->total->toBe(17509)
        ->and($invoice->issued_on->toDateString())->toBe('2099-06-15')
        ->and($invoice->due_on->toDateString())->toBe('2099-07-15');

    [$first, $second] = $invoice->lines->all();

    expect($first->worked_on->toDateString())->toBe('2099-06-02')
        ->and($first)
        ->description->toBe('Fixed the contact form.')
        ->quantity->toBe('1.50')
        ->unit_price->toBe(6000)
        ->amount->toBe(9000)
        ->position->toBe(1)
        ->and($second->worked_on->toDateString())->toBe('2099-06-10')
        ->and($second)
        ->description->toBe('Designed the home page.')
        ->quantity->toBe('0.83')
        ->unit_price->toBe(7500)
        ->amount->toBe(6225)
        ->position->toBe(2);

    expect($form->fresh()->invoice_line_id)->toBe($first->id)
        ->and($design->fresh()->invoice_line_id)->toBe($second->id)
        ->and($kept->fresh()->invoice_line_id)->toBeNull();
});

it('saves the same totals as the live preview, rounded to the cent', function (int $rate, string $subtotal, string $tax, string $total, int $storedTax): void {
    $this->project->update(['hourly_rate' => $rate]);
    timeToInvoice($this->project, 60, 'One hour.');

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->click('@invoice-select-all')
        ->assertSeeIn('@invoice-subtotal', $subtotal)
        ->assertSeeIn('@invoice-tax', $tax)
        ->assertSeeIn('@invoice-total', $total)
        ->press('@invoice-submit')
        ->assertSee('Invoice created!')
        ->assertSeeIn('@invoice-subtotal', $subtotal)
        ->assertSeeIn('@invoice-tax', $tax)
        ->assertSeeIn('@invoice-total', $total)
        ->assertNoJavascriptErrors();

    expect(Invoice::firstOrFail())
        ->subtotal->toBe($rate)
        ->tax->toBe($storedTax)
        ->total->toBe($rate + $storedTax);
})->with([
    'tax of exactly half a cent more' => [1010, '$10.10', '$1.52', '$11.62', 152],
    'tax just under half a cent' => [1003, '$10.03', '$1.50', '$11.53', 150],
    'thousands separator' => [187500, '$1,875.00', '$281.25', '$2,156.25', 28125],
]);

it('charges no tax and prints no tax number for a business without a tax number', function (): void {
    $this->user->update(['tax_number' => null]);
    timeToInvoice($this->project, 120, 'Two hours.');

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->click('@invoice-select-all')
        ->assertSeeIn('@invoice-subtotal', '$150.00')
        ->assertSeeIn('@invoice-total', '$150.00')
        ->assertMissing('@invoice-tax')
        ->press('@invoice-submit')
        ->assertSee('Invoice created!')
        ->assertMissing('@invoice-tax')
        ->assertMissing('@invoice-tax-number')
        ->assertSeeIn('@invoice-total', '$150.00')
        ->assertNoJavascriptErrors();

    expect(Invoice::firstOrFail())
        ->tax_rate->toBe(0)
        ->tax->toBe(0)
        ->subtotal->toBe(15000)
        ->total->toBe(15000);
});

it('lists only the time that can still be billed to the chosen client, archived projects included', function (): void {
    $archived = Project::factory()->archived()->for($this->user)->for($this->client)->create(['name' => 'Old Site', 'hourly_rate' => 5000]);
    $active = timeToInvoice($this->project, 60, 'Active project work.');
    $old = timeToInvoice($archived, 60, 'Archived project work.');
    $nonBillable = TimeEntry::factory()->nonBillable()->for($this->project)->create(['description' => 'Internal meeting.']);
    $invoiced = TimeEntry::factory()->invoiced()->for($this->project)->create(['description' => 'Already billed work.']);
    $otherClient = Client::factory()->for($this->user)->create(['name' => 'Other Client']);
    timeToInvoice(Project::factory()->for($this->user)->for($otherClient)->create(), 60, 'Work for the other client.');
    TimeEntry::factory()->create(['description' => 'Work of another user.']);

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->assertCount('@invoice-time-entry', 2)
        ->assertSee('Active project work.')
        ->assertSee('Archived project work.')
        ->assertSee('Archived')
        ->assertDontSee('Internal meeting.')
        ->assertDontSee('Already billed work.')
        ->assertDontSee('Work for the other client.')
        ->assertDontSee('Work of another user.')
        ->click('@invoice-select-all')
        ->assertSeeIn('@invoice-subtotal', '$125.00')
        ->press('@invoice-submit')
        ->assertSee('Invoice created!')
        ->assertCount('@invoice-line', 2)
        ->assertNoJavascriptErrors();

    $invoice = Invoice::query()->where('number', '!=', $invoiced->invoiceLine->invoice->number)->latest('id')->firstOrFail();

    expect($invoice->subtotal)->toBe(12500)
        ->and($active->fresh()->invoiceLine->invoice_id)->toBe($invoice->id)
        ->and($old->fresh()->invoiceLine->invoice_id)->toBe($invoice->id)
        ->and($nonBillable->fresh()->invoice_line_id)->toBeNull()
        ->and($invoiced->fresh()->invoice_line_id)->toBe($invoiced->invoice_line_id)
        ->and(TimeEntry::whereNull('invoice_line_id')->count())->toBe(3);
});

it('disables time without any hourly rate, offers to add one, and still allows a rate of zero', function (): void {
    $this->user->update(['default_hourly_rate' => null]);
    $unpriced = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Unpriced', 'hourly_rate' => null]);
    $free = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Charity', 'hourly_rate' => 0]);
    $priced = timeToInvoice($this->project, 60, 'Priced work.');
    $noRate = timeToInvoice($unpriced, 60, 'Unpriced work.');
    $zero = timeToInvoice($free, 60, 'Free work.');

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->assertDisabled('#time-entry-'.$noRate->id)
        ->assertEnabled('#time-entry-'.$zero->id)
        ->assertSee('No hourly rate')
        ->assertCount('@invoice-add-rate', 1)
        ->click('@invoice-select-all')
        ->assertChecked('#time-entry-'.$priced->id)
        ->assertChecked('#time-entry-'.$zero->id)
        ->assertNotChecked('#time-entry-'.$noRate->id)
        ->assertSeeIn('@invoice-subtotal', '$75.00')
        ->click('@invoice-add-rate')
        ->assertPathIs('/projects/unpriced')
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(0);
});

it('proposes a due date after the payment delay of the profile and lets it be changed', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));
    $this->user->update(['default_payment_days' => 15]);
    timeToInvoice($this->project, 60, 'One hour.');

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->assertValue('#issued_on', '2099-06-15')
        ->assertAttribute('#issued_on', 'max', '2099-06-15')
        ->assertValue('#due_on', '2099-06-30')
        ->fill('issued_on', '2099-06-01')
        ->fill('due_on', '2099-08-01')
        ->click('@invoice-select-all')
        ->press('@invoice-submit')
        ->assertSeeIn('@invoice-issued-on', 'Jun 1, 2099')
        ->assertSeeIn('@invoice-due-on', 'Aug 1, 2099')
        ->assertNoJavascriptErrors();

    $invoice = Invoice::firstOrFail();

    expect($invoice->issued_on->toDateString())->toBe('2099-06-01')
        ->and($invoice->due_on->toDateString())->toBe('2099-08-01');
});

it('lets the client be changed from the time to invoice', function (): void {
    timeToInvoice($this->project, 60, 'One hour.');

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->click('@invoice-change-client')
        ->assertPathIs('/invoices/create')
        ->assertVisible('@invoice-client-form')
        ->assertMissing('@invoice-form')
        ->assertNoJavascriptErrors();
});

it('invites to add a client first when there is none', function (): void {
    $this->client->projects()->delete();
    $this->client->delete();

    $this->actingAs($this->user);

    visit(route('invoice.create'))
        ->assertSeeIn('@invoice-no-client', 'Add a client first')
        ->assertMissing('@invoice-client-form')
        ->click('@invoice-no-client-link')
        ->assertPathIs('/clients')
        ->assertNoJavascriptErrors();
});

it('says that there is no time to invoice for a client without billable time', function (): void {
    TimeEntry::factory()->nonBillable()->for($this->project)->create();

    $this->actingAs($this->user);

    visit(route('invoice.create', ['client' => 'acme-corp']))
        ->assertSeeIn('@invoice-no-time', 'No time to invoice')
        ->assertMissing('@invoice-form')
        ->click('@invoice-projects-link')
        ->assertPathIs('/projects')
        ->assertNoJavascriptErrors();
});

it('computes the quantity, the amount and the tax of the invoice in whole cents', function (int $entries, int $minutes, int $rate, string $quantity, int $amount, int $tax, int $total): void {
    $this->project->update(['hourly_rate' => $rate]);
    $logged = array_map(fn (int $index): TimeEntry => timeToInvoice($this->project, $minutes, "Work {$index}."), range(1, $entries));

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, $logged))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Invoice created!');

    $invoice = Invoice::firstOrFail();

    expect(InvoiceLine::count())->toBe($entries)
        ->and($invoice->lines->pluck('quantity')->unique()->values()->all())->toBe([$quantity])
        ->and($invoice->lines->pluck('amount')->unique()->values()->all())->toBe([$amount])
        ->and($invoice)
        ->subtotal->toBe($amount * $entries)
        ->tax_rate->toBe(15)
        ->tax->toBe($tax)
        ->total->toBe($total);
})->with([
    '50 min at $75.00' => [1, 50, 7500, '0.83', 6225, 934, 7159],
    '1 min, tax of 22.5 cents rounded up' => [1, 1, 7500, '0.02', 150, 23, 173],
    'line amount of 6266.5 cents rounded up' => [1, 50, 7550, '0.83', 6267, 940, 7207],
    'tax of 151.5 cents' => [1, 60, 1010, '1.00', 1010, 152, 1162],
    'tax of 150.45 cents' => [1, 60, 1003, '1.00', 1003, 150, 1153],
    'tax of 150.6 cents' => [1, 60, 1004, '1.00', 1004, 151, 1155],
    'tax computed on the subtotal, not line by line' => [2, 60, 1010, '1.00', 1010, 303, 2323],
    'rate of zero' => [1, 60, 0, '1.00', 0, 0, 0],
    '24 hours' => [1, 1440, 15000, '24.00', 360000, 54000, 414000],
]);

it('bills the rate of the project, or the default rate of the profile when it has none', function (?int $projectRate, int $unitPrice): void {
    $this->project->update(['hourly_rate' => $projectRate]);
    $entry = timeToInvoice($this->project, 120, 'Two hours.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$entry]))
        ->assertSessionHasNoErrors();

    expect(InvoiceLine::firstOrFail())
        ->unit_price->toBe($unitPrice)
        ->amount->toBe($unitPrice * 2);
})->with([
    'rate of the project' => [7500, 7500],
    'default rate of the profile' => [null, 6000],
    'project rate of zero wins over the default rate' => [0, 0],
]);

it('accepts a due date on the issue date and up to the end of 2099', function (string $issuedOn, string $dueOn): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));
    $entry = timeToInvoice($this->project, 60, 'One hour.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$entry], ['issued_on' => $issuedOn, 'due_on' => $dueOn]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Invoice created!');

    $invoice = Invoice::firstOrFail();

    expect($invoice->issued_on->toDateString())->toBe($issuedOn)
        ->and($invoice->due_on->toDateString())->toBe($dueOn);
})->with([
    'due the day it is issued' => ['2026-06-15', '2026-06-15'],
    'past issue date, due the same day' => ['2026-03-01', '2026-03-01'],
    'last accepted due date' => ['2026-06-15', '2099-12-31'],
]);

it('numbers the invoices one after the other', function (): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));
    $first = timeToInvoice($this->project, 60, 'First.');
    $second = timeToInvoice($this->project, 60, 'Second.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$first]))
        ->assertRedirect('/invoices/2026-001');
    $this->post(route('invoice.store'), newInvoiceData($this->client, [$second]))
        ->assertRedirect('/invoices/2026-002');

    expect(Invoice::orderBy('id')->pluck('number')->all())->toBe(['2026-001', '2026-002']);
});

it('takes the year of the number from the issue date, each year with its own series', function (): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));
    Invoice::factory()->for($this->user)->for($this->client)->create(['issued_on' => '2026-01-05', 'number' => '2026-004']);
    $old = timeToInvoice($this->project, 60, 'Old year.');
    $new = timeToInvoice($this->project, 60, 'This year.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$old], ['issued_on' => '2025-12-31']))
        ->assertRedirect('/invoices/2025-001');
    $this->post(route('invoice.store'), newInvoiceData($this->client, [$new]))
        ->assertRedirect('/invoices/2026-005');

    expect(Invoice::count())->toBe(3);
});

it('keeps counting after 999', function (): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));
    Invoice::factory()->for($this->user)->for($this->client)->create(['number' => '2026-999']);
    $first = timeToInvoice($this->project, 60, 'First.');
    $second = timeToInvoice($this->project, 60, 'Second.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$first]))
        ->assertRedirect('/invoices/2026-1000');
    $this->post(route('invoice.store'), newInvoiceData($this->client, [$second]))
        ->assertRedirect('/invoices/2026-1001');

    $this->get('/invoices/2026-1001')->assertOk()->assertSee('Invoice 2026-1001');

    expect(Invoice::count())->toBe(3);
});

it('gives each user their own series, and shows each one their invoice at the same address', function (): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));
    $other = User::factory()->create(['business_name' => 'South Studio', 'default_hourly_rate' => 5000, 'default_payment_days' => 30]);
    $otherClient = Client::factory()->for($other)->create(['name' => 'Southern Client']);
    $otherProject = Project::factory()->for($other)->for($otherClient)->create(['hourly_rate' => 5000]);
    $mine = timeToInvoice($this->project, 60, 'Northern work.');
    $theirs = timeToInvoice($otherProject, 60, 'Southern work.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$mine]))
        ->assertRedirect('/invoices/2026-001');
    $this->actingAs($other)
        ->post(route('invoice.store'), newInvoiceData($otherClient, [$theirs]))
        ->assertRedirect('/invoices/2026-001');

    $this->actingAs($this->user)->get('/invoices/2026-001')
        ->assertOk()->assertSee('Northern work.')->assertDontSee('Southern work.')->assertDontSee('South Studio');
    $this->actingAs($other)->get('/invoices/2026-001')
        ->assertOk()->assertSee('Southern work.')->assertDontSee('Northern work.')->assertDontSee('North Studio');

    expect(Invoice::count())->toBe(2)
        ->and($this->user->invoices()->value('number'))->toBe('2026-001')
        ->and($other->invoices()->value('number'))->toBe('2026-001');
});

it('keeps the amounts, the tax rate and the lines when the rates, the project or the profile change later', function (?string $taxNumber, ?string $newTaxNumber, int $taxRate, string $shownTotal): void {
    $this->user->update(['tax_number' => $taxNumber]);
    $byProject = timeToInvoice($this->project, 60, 'At the project rate.');
    $support = Project::factory()->for($this->user)->for($this->client)->create(['hourly_rate' => null]);
    $byDefault = timeToInvoice($support, 60, 'At the default rate.');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), newInvoiceData($this->client, [$byProject, $byDefault]))
        ->assertSessionHasNoErrors();

    $before = storedInvoices();

    $this->user->update(['tax_number' => $newTaxNumber, 'default_hourly_rate' => 99900]);
    $this->project->update(['hourly_rate' => 88800, 'name' => 'Renamed project', 'status' => 'archived']);

    $this->actingAs($this->user->fresh())
        ->get(route('invoice.show', Invoice::firstOrFail()))
        ->assertOk()
        ->assertSee($shownTotal)
        ->assertDontSee('$888.00')
        ->assertDontSee('$999.00');

    expect(storedInvoices())->toBe($before)
        ->and(Invoice::firstOrFail()->tax_rate)->toBe($taxRate);
})->with([
    'tax number removed afterwards' => ['123456789 RT0001', null, 15, '$155.25'],
    'tax number added afterwards' => [null, '987654321 RT0001', 0, '$135.00'],
]);
