<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;

const INVOICED_TIME_REFUSAL = 'This time is on an invoice and cannot be changed.';

/**
 * Puts a time entry on an invoice of its user with a chosen number.
 */
function billTimeOn(TimeEntry $entry, string $number): Invoice
{
    $invoice = Invoice::factory()->create([
        'user_id' => $entry->user_id,
        'client_id' => $entry->project->client_id,
        'number' => $number,
    ]);

    $entry->update(['invoice_line_id' => InvoiceLine::factory()->for($invoice)->create()->id]);

    return $invoice;
}

beforeEach(function (): void {
    $this->user = User::factory()->create(['business_name' => 'North Studio', 'default_payment_days' => 30]);
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
    $this->entry = TimeEntry::factory()->for($this->project)->create([
        'worked_on' => '2026-01-15',
        'minutes' => 90,
        'description' => 'Billed work.',
    ]);
});

it('marks invoiced time with a badge leading to its own invoice, without an Edit link', function (): void {
    $second = TimeEntry::factory()->for($this->project)->create(['description' => 'Billed later.', 'worked_on' => '2026-01-20']);
    TimeEntry::factory()->for($this->project)->create(['description' => 'Still open.', 'worked_on' => '2026-01-25']);
    billTimeOn($this->entry, '2026-001');
    billTimeOn($second, '2026-002');

    $this->actingAs($this->user);

    $billed = '[data-test="time-entry"]:has-text("Billed work.")';
    $later = '[data-test="time-entry"]:has-text("Billed later.")';
    $open = '[data-test="time-entry"]:has-text("Still open.")';

    visit(route('project.show', $this->project))
        ->assertCount('@time-entry-invoiced', 2)
        ->assertCount('@time-entry-edit', 1)
        ->assertSeeIn($billed, 'Invoiced')
        ->assertNotPresent($billed.' [data-test="time-entry-edit"]')
        ->assertNotPresent($later.' [data-test="time-entry-edit"]')
        ->assertPresent($open.' [data-test="time-entry-edit"]')
        ->assertNotPresent($open.' [data-test="time-entry-invoiced"]')
        ->assertAttributeContains($later.' [data-test="time-entry-invoiced"]', 'href', '/invoices/2026-002')
        ->click($billed.' [data-test="time-entry-invoiced"]')
        ->assertPathIs('/invoices/2026-001')
        ->assertNoJavascriptErrors();
});

it('refuses to open the Edit time page of invoiced time and explains why', function (): void {
    billTimeOn($this->entry, '2026-001');
    $before = $this->entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->assertPathIs('/projects/website-redesign')
        ->assertSeeIn('@flash-error', INVOICED_TIME_REFUSAL)
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->getAttributes())->toBe($before);
});

it('refuses to open, correct or delete invoiced time, whatever is sent', function (string $method, string $route, array $data, ProjectStatus $status): void {
    billTimeOn($this->entry, '2026-001');
    $this->project->update(['status' => $status]);
    $before = $this->entry->fresh()->getAttributes();

    $this->actingAs($this->user)
        ->call($method, route($route, $this->entry), $data)
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', INVOICED_TIME_REFUSAL)
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(1)
        ->and($this->entry->fresh()->getAttributes())->toBe($before)
        ->and(Invoice::count())->toBe(1)
        ->and(InvoiceLine::count())->toBe(1);
})->with([
    'Edit time page' => ['GET', 'time-entry.edit', []],
    'correction with valid data' => ['PATCH', 'time-entry.update', [
        'worked_on' => '2026-02-20', 'hours' => '3', 'minutes' => '0', 'description' => 'Inflated.', 'billable' => '1',
    ]],
    'correction with invalid data' => ['PATCH', 'time-entry.update', ['worked_on' => 'nope', 'hours' => '99']],
    'correction with nothing' => ['PATCH', 'time-entry.update', []],
    'deleting' => ['DELETE', 'time-entry.destroy', []],
])->with([
    'active project' => [ProjectStatus::Active],
    'archived project, the invoice message wins' => [ProjectStatus::Archived],
]);

it('refuses to delete a client that has an invoice but no project and keeps both', function (): void {
    $client = Client::factory()->for($this->user)->create(['name' => 'Billed Client']);
    $invoice = Invoice::factory()->sent()->for($this->user)->for($client)->create();

    $this->actingAs($this->user);

    visit(route('client.show', $client))
        ->click('@client-delete')
        ->click('@client-delete-confirm')
        ->assertPathIs('/clients/billed-client')
        ->assertSeeIn('@flash-error', 'This client has invoices and cannot be deleted.')
        ->assertNoJavascriptErrors();

    expect(Client::find($client->id))->not->toBeNull()
        ->and(Invoice::find($invoice->id))->not->toBeNull();
});

it('refuses to delete a client with invoices when the request is sent straight to the server', function (string $state): void {
    $client = Client::factory()->for($this->user)->create();
    $invoice = Invoice::factory()->for($this->user)->for($client)->state(['status' => $state])->create();

    $this->actingAs($this->user)
        ->delete(route('client.destroy', $client))
        ->assertRedirect(route('client.show', $client))
        ->assertSessionHas('error', 'This client has invoices and cannot be deleted.')
        ->assertSessionMissing('success');

    expect(Client::find($client->id))->not->toBeNull()
        ->and(Invoice::find($invoice->id))->not->toBeNull();
})->with(['draft', 'sent', 'paid', 'cancelled']);
