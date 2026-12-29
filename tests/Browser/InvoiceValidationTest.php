<?php

declare(strict_types=1);

use App\Actions\CreateInvoice;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

const INVOICE_UNAVAILABLE = 'Some of the chosen time entries cannot be invoiced. Please check your selection.';

// Turns off the browser checks (required, max) so the form reaches the server.
const INVOICE_NO_VALIDATE = <<<'JS'
document.querySelector('[data-test="invoice-form"]').noValidate = true;
JS;

/**
 * Valid data of the "New invoice" form, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function checkedInvoiceData(Client $client, TimeEntry $entry, array $changes = []): array
{
    return [
        'client_id' => (string) $client->id,
        'time_entries' => [(string) $entry->id],
        'issued_on' => '2026-06-15',
        'due_on' => '2026-07-15',
        ...$changes,
    ];
}

/**
 * How many invoices and lines exist, and which time is linked: must not move after a refusal.
 *
 * @return array<string, mixed>
 */
function invoicingState(): array
{
    return [
        'invoices' => Invoice::count(),
        'lines' => InvoiceLine::count(),
        'links' => TimeEntry::orderBy('id')->pluck('invoice_line_id', 'id')->all(),
    ];
}

/**
 * Tells whether the box of this time entry is ticked in the HTML of the page.
 */
function isTickedInPage(string $html, TimeEntry $entry): bool
{
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    return $page->getElementById('time-entry-'.$entry->id)?->hasAttribute('checked') ?? false;
}

beforeEach(function (): void {
    $this->travelTo(Date::parse('2026-06-15 10:00', 'America/Moncton'));

    $this->user = User::factory()->create([
        'business_name' => 'North Studio',
        'tax_number' => '123456789 RT0001',
        'default_hourly_rate' => null,
        'default_payment_days' => 30,
    ]);
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['hourly_rate' => 7500]);
    $this->entry = TimeEntry::factory()->for($this->project)->create(['minutes' => 60, 'description' => 'Valid work.']);
    // Relative on purpose: here, route() would give the address of the Herd site, not of the test server.
    $this->url = '/invoices/create?client=acme-corp';
});

/*
 * Time entries that cannot be billed, each one built only for its own case.
 */
dataset('refused time entries', [
    'already invoiced' => [fn (): array => [TimeEntry::factory()->invoiced()->for($this->project)->create()->id]],
    'non-billable' => [fn (): array => [TimeEntry::factory()->nonBillable()->for($this->project)->create()->id]],
    'of another client of the user' => [fn (): array => [
        TimeEntry::factory()->for(Project::factory()->for($this->user)->create(['hourly_rate' => 7500]))->create()->id,
    ]],
    'of another user' => [fn (): array => [TimeEntry::factory()->create()->id]],
    'without any hourly rate' => [fn (): array => [
        TimeEntry::factory()->for(Project::factory()->for($this->user)->for($this->client)->create(['hourly_rate' => null]))->create()->id,
    ]],
    'sent twice' => [fn (): array => [$this->entry->id, $this->entry->id]],
    'valid one mixed with an invoiced one' => [fn (): array => [$this->entry->id, TimeEntry::factory()->invoiced()->for($this->project)->create()->id]],
    'valid one mixed with one of another user' => [fn (): array => [$this->entry->id, TimeEntry::factory()->create()->id]],
    'id that does not exist' => [fn (): array => [999999]],
    'id of zero' => [fn (): array => [0]],
    'negative id' => [fn (): array => [-1]],
    'huge id' => [fn (): array => [str_repeat('9', 40)]],
    'text' => [fn (): array => ['abc']],
    'id followed by letters' => [fn (): array => [$this->entry->id.'abc']],
    'nested list' => [fn (): array => [[$this->entry->id]]],
]);

it('refuses time that cannot be invoiced and saves nothing', function (array $ids): void {
    Mail::fake();
    Notification::fake();
    $before = invoicingState();

    $this->actingAs($this->user)
        ->from($this->url)
        ->post(route('invoice.store'), checkedInvoiceData($this->client, $this->entry, ['time_entries' => $ids]))
        ->assertRedirect($this->url)
        ->assertSessionHasErrors(['time_entries' => INVOICE_UNAVAILABLE])
        ->assertSessionMissing('success');

    expect(invoicingState())->toBe($before)
        ->and($this->entry->fresh()->invoice_line_id)->toBeNull();

    Mail::assertNothingOutgoing();
    Notification::assertNothingSent();
})->with('refused time entries');

// Followed redirect: the form must be displayed again without crashing on the forged values.
it('shows the form again with the message and keeps the valid box ticked after refused time', function (array $ids): void {
    $before = invoicingState();
    $sent = [(string) $this->entry->id, ...array_map(fn (mixed $id): mixed => is_int($id) ? (string) $id : $id, $ids)];

    $response = $this->actingAs($this->user)
        ->from($this->url)
        ->followingRedirects()
        ->post(route('invoice.store'), checkedInvoiceData($this->client, $this->entry, ['time_entries' => $sent]))
        ->assertOk()
        ->assertSee('data-test="error-time_entries"', false)
        ->assertSee(INVOICE_UNAVAILABLE)
        ->assertDontSee('Invoice created!');

    expect(isTickedInPage($response->getContent(), $this->entry))->toBeTrue()
        ->and(invoicingState())->toBe($before);
})->with('refused time entries');

it('asks for at least one time entry when none is sent', function (mixed $sent): void {
    $data = checkedInvoiceData($this->client, $this->entry);
    unset($data['time_entries']);

    if ($sent !== null) {
        $data['time_entries'] = $sent;
    }

    $before = invoicingState();

    $this->actingAs($this->user)
        ->from($this->url)
        ->followingRedirects()
        ->post(route('invoice.store'), $data)
        ->assertOk()
        ->assertSee('data-test="error-time_entries"', false)
        ->assertSee('Choose at least one time entry.');

    expect(invoicingState())->toBe($before);
})->with([
    'nothing sent' => [null],
    'empty list' => [[]],
    'empty text' => [''],
    'text instead of a list' => ['abc'],
    'one id instead of a list' => ['1'],
]);

it('refuses a missing or wrong client and saves nothing', function (string|array|null $clientId, string $message): void {
    $before = invoicingState();
    $data = checkedInvoiceData($this->client, $this->entry);
    $data['client_id'] = $clientId;

    $this->actingAs($this->user)
        ->from($this->url)
        ->post(route('invoice.store'), $data)
        ->assertRedirect($this->url)
        ->assertSessionHasErrors(['client_id' => $message])
        ->assertSessionDoesntHaveErrors('time_entries')
        ->assertSessionMissing('success');

    // Followed redirect: the page it goes back to shows the message and does not crash.
    $this->from($this->url)
        ->followingRedirects()
        ->post(route('invoice.store'), $data)
        ->assertOk()
        ->assertSee('data-test="error-client_id"', false)
        ->assertSee($message);

    expect(invoicingState())->toBe($before);
})->with([
    'missing' => [null, 'Please choose a client.'],
    'empty' => ['', 'Please choose a client.'],
    'sent as a list' => [fn (): array => [$this->client->id], 'Please choose a client.'],
    'text' => ['abc', 'Please choose a valid client.'],
    'unknown' => ['999999', 'Please choose a valid client.'],
    'of another user' => [fn (): string => (string) Client::factory()->create()->id, 'Please choose a valid client.'],
]);

it('refuses a wrong issue or due date, shows the form again and saves nothing', function (array $changes, string $field, string $message): void {
    $before = invoicingState();

    $this->actingAs($this->user)
        ->from($this->url)
        ->post(route('invoice.store'), checkedInvoiceData($this->client, $this->entry, $changes))
        ->assertRedirect($this->url)
        ->assertSessionHasErrors([$field => $message])
        ->assertSessionMissing('success');

    // Followed redirect: the form is displayed again, with the message and the box still ticked.
    $response = $this->from($this->url)
        ->followingRedirects()
        ->post(route('invoice.store'), checkedInvoiceData($this->client, $this->entry, $changes))
        ->assertOk()
        ->assertSeeInOrder(['data-test="error-'.$field.'"', $message], false);

    expect(isTickedInPage($response->getContent(), $this->entry))->toBeTrue()
        ->and(invoicingState())->toBe($before);
})->with([
    'missing issue date' => [['issued_on' => ''], 'issued_on', 'Please choose an issue date.'],
    'issue date in another format' => [['issued_on' => '15/06/2026'], 'issued_on', 'Please choose a valid issue date.'],
    'issue date that is text' => [['issued_on' => 'today'], 'issued_on', 'Please choose a valid issue date.'],
    'issue date that does not exist' => [['issued_on' => '2026-02-30'], 'issued_on', 'Please choose a valid issue date.'],
    'issue date sent as a list' => [['issued_on' => ['2026-06-15']], 'issued_on', 'Please choose an issue date.'],
    'issue date tomorrow' => [['issued_on' => '2026-06-16'], 'issued_on', 'The issue date cannot be in the future.'],
    'missing due date' => [['due_on' => ''], 'due_on', 'Please choose a due date.'],
    'due date in another format' => [['due_on' => '15/07/2026'], 'due_on', 'Please choose a valid due date.'],
    'due date that is text' => [['due_on' => 'next month'], 'due_on', 'Please choose a valid due date.'],
    'due date that does not exist' => [['due_on' => '2026-02-30'], 'due_on', 'Please choose a valid due date.'],
    'due date sent as a list' => [['due_on' => ['2026-07-15']], 'due_on', 'Please choose a due date.'],
    'due date before the issue date' => [['due_on' => '2026-06-14'], 'due_on', 'The due date cannot be before the issue date.'],
    'due date in 2100' => [['due_on' => '2100-01-01'], 'due_on', 'The due date must be before 2100.'],
]);

it('reports every missing field when nothing is sent', function (): void {
    $before = invoicingState();

    $this->actingAs($this->user)
        ->post(route('invoice.store'), [])
        ->assertSessionHasErrors([
            'client_id' => 'Please choose a client.',
            'time_entries' => 'Choose at least one time entry.',
            'issued_on' => 'Please choose an issue date.',
            'due_on' => 'Please choose a due date.',
        ]);

    expect(invoicingState())->toBe($before);
});

it('refuses tomorrow as issue date in the evening, although it is already tomorrow in UTC', function (): void {
    $this->travelTo(Date::parse('2026-06-15 21:00', 'America/Moncton'));
    expect(now()->utc()->toDateString())->toBe('2026-06-16');

    $this->actingAs($this->user)
        ->post(route('invoice.store'), checkedInvoiceData($this->client, $this->entry, ['issued_on' => '2026-06-16']))
        ->assertSessionHasErrors(['issued_on' => 'The issue date cannot be in the future.']);

    expect(Invoice::count())->toBe(0);
});

it('shows the message in the browser when no time is ticked', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));

    $this->actingAs($this->user);

    visit($this->url)
        ->press('@invoice-submit')
        ->assertPathIs('/invoices/create')
        ->assertSeeIn('@error-time_entries', 'Choose at least one time entry.')
        ->assertNotChecked('#time-entry-'.$this->entry->id)
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(0)
        ->and(InvoiceLine::count())->toBe(0)
        ->and($this->entry->fresh()->invoice_line_id)->toBeNull();
});

it('keeps the ticked time, the totals and the typed date after a date error in the browser', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));
    $other = TimeEntry::factory()->for($this->project)->create(['minutes' => 120]);

    $this->actingAs($this->user);

    visit($this->url)
        ->check('#time-entry-'.$this->entry->id)
        ->fill('due_on', '2099-06-01')
        ->press('@invoice-submit')
        ->assertPathIs('/invoices/create')
        ->assertSeeIn('@error-due_on', 'The due date cannot be before the issue date.')
        ->assertChecked('#time-entry-'.$this->entry->id)
        ->assertNotChecked('#time-entry-'.$other->id)
        ->assertValue('#due_on', '2099-06-01')
        ->assertSeeIn('@invoice-subtotal', '$75.00')
        ->assertSeeIn('@invoice-total', '$86.25')
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(0)
        ->and(InvoiceLine::count())->toBe(0)
        ->and(TimeEntry::whereNotNull('invoice_line_id')->count())->toBe(0);
});

it('shows the server message for an empty due date in the browser', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));

    $this->actingAs($this->user);

    $page = visit($this->url)
        ->check('#time-entry-'.$this->entry->id)
        ->fill('due_on', '');
    $page->script(INVOICE_NO_VALIDATE);
    $page->press('@invoice-submit')
        ->assertSeeIn('@error-due_on', 'Please choose a due date.')
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(0);
});

it('explains why in the browser when the chosen time was invoiced in the meantime', function (): void {
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));

    $this->actingAs($this->user);

    $page = visit($this->url)->check('#time-entry-'.$this->entry->id);

    // Another tab bills the same hour before this form is sent.
    app(CreateInvoice::class)->handle(checkedInvoiceData($this->client, $this->entry, [
        'issued_on' => '2099-06-15',
        'due_on' => '2099-07-15',
    ]), $this->user);

    $page->press('@invoice-submit')
        ->assertPathIs('/invoices/create')
        ->assertSeeIn('@invoice-no-time', 'No time to invoice')
        ->assertSeeIn('@error-time_entries', INVOICE_UNAVAILABLE)
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(1)
        ->and(InvoiceLine::count())->toBe(1);
});

// The entries may change between the validation and the save: the Action checks again.
it('saves nothing when the time changed after the validation', function (Closure $change): void {
    $other = TimeEntry::factory()->for($this->project)->create();
    $data = checkedInvoiceData($this->client, $this->entry, ['time_entries' => [$other->id, $this->entry->id]]);

    $change->call($this);
    $before = invoicingState();

    expect(fn (): Invoice => app(CreateInvoice::class)->handle($data, $this->user))
        ->toThrow(ValidationException::class, INVOICE_UNAVAILABLE);

    expect(invoicingState())->toBe($before)
        ->and($other->fresh()->invoice_line_id)->toBeNull();
})->with([
    'invoiced by another request' => [function (): void {
        $line = InvoiceLine::factory()->for(Invoice::factory()->for($this->user)->for($this->client)->create())->create();
        $this->entry->update(['invoice_line_id' => $line->id]);
    }],
    'made non-billable' => [function (): void {
        $this->entry->update(['billable' => false]);
    }],
    'deleted' => [function (): void {
        $this->entry->delete();
    }],
    'project rate removed' => [function (): void {
        $this->project->update(['hourly_rate' => null]);
    }],
]);

it('refuses an empty selection in the Action too', function (): void {
    expect(fn (): Invoice => app(CreateInvoice::class)->handle(checkedInvoiceData($this->client, $this->entry, ['time_entries' => []]), $this->user))
        ->toThrow(ValidationException::class, INVOICE_UNAVAILABLE);

    expect(Invoice::count())->toBe(0)
        ->and(InvoiceLine::count())->toBe(0);
});

it('sends a user without a business name to the business profile with a message and saves nothing', function (?string $businessName, string $method, bool $valid): void {
    $this->user->update(['business_name' => $businessName]);
    $before = invoicingState();

    $url = $method === 'GET' ? route('invoice.create', $valid ? ['client' => $this->client->slug] : []) : route('invoice.store');
    $data = $method === 'POST' && $valid ? checkedInvoiceData($this->client, $this->entry) : [];

    $this->actingAs($this->user)
        ->call($method, $url, $data)
        ->assertRedirect(route('business.edit'))
        ->assertSessionHas('error', 'Add your business name before creating an invoice.')
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success');

    expect(invoicingState())->toBe($before);
})->with([
    'no business name' => [null],
    'empty business name' => [''],
])->with([
    'New invoice page' => ['GET', false],
    'New invoice page of a client' => ['GET', true],
    'saving valid data' => ['POST', true],
    'saving invalid data' => ['POST', false],
]);

it('shows the business profile and the message when New invoice is clicked without a business name', function (): void {
    // In the browser the frozen date must be after the real one, or the session cookie has expired.
    $this->travelTo(Date::parse('2099-06-15 10:00', 'America/Moncton'));
    $this->user->update(['business_name' => null]);

    $this->actingAs($this->user);

    visit(route('invoice.index'))
        ->click('@invoice-new')
        ->assertPathIs('/business')
        ->assertSeeIn('@flash-error', 'Add your business name before creating an invoice.')
        ->assertNoJavascriptErrors();

    expect(Invoice::count())->toBe(0);
});
