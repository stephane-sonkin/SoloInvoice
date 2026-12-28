<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
    $this->entry = TimeEntry::factory()->for($this->project)->create([
        'worked_on' => '2026-01-15',
        'minutes' => 90,
        'description' => 'Time to delete',
    ]);
});

it('asks for a confirmation and deletes only that entry', function (): void {
    $kept = TimeEntry::factory()->for($this->project)->create(['description' => 'Time to keep', 'worked_on' => '2026-01-10', 'minutes' => 45]);
    $sameUserProject = Project::factory()->for($this->user)->for($this->client)->create();
    $elsewhere = TimeEntry::factory()->for($sameUserProject)->create(['description' => 'Time to delete']);
    $foreign = TimeEntry::factory()->create(['description' => 'Time to delete']);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertSeeIn('@project-time-total', '2 h 15 min')
        ->click('[data-test="time-entry"]:has-text("Time to delete") [data-test="time-entry-edit"]')
        ->assertMissing('@modal-delete-time-entry')
        ->click('@time-entry-delete')
        ->assertVisible('@modal-delete-time-entry')
        ->assertSeeIn('@modal-delete-time-entry', 'Delete this time entry?')
        ->assertSeeIn('@modal-delete-time-entry', '1 h 30 min on Jan 15, 2026 will be deleted for good.')
        ->click('@time-entry-delete-confirm')
        ->assertPathIs('/projects/website-redesign')
        ->assertSeeIn('@flash-success', 'Time deleted!')
        ->assertCount('@time-entry', 1)
        ->assertSeeIn('@time-entry-description', 'Time to keep')
        ->assertDontSee('Time to delete')
        ->assertSeeIn('@project-time-total', '45 min')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::find($this->entry->id))->toBeNull()
        ->and(TimeEntry::find($kept->id))->not->toBeNull()
        ->and(TimeEntry::find($elsewhere->id))->not->toBeNull()
        ->and(TimeEntry::find($foreign->id))->not->toBeNull()
        ->and(TimeEntry::count())->toBe(3)
        ->and(Project::find($this->project->id))->not->toBeNull();
});

it('shows the empty list after the last entry is deleted and lets the project be deleted again', function (): void {
    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->click('@time-entry-delete')
        ->click('@time-entry-delete-confirm')
        ->assertPathIs('/projects/website-redesign')
        ->assertSee('Time deleted!')
        ->assertSeeIn('@time-entry-empty', 'No time logged yet')
        ->assertSeeIn('@project-time-total', '0 min')
        ->assertMissing('@time-entry')
        ->click('@project-delete')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects')
        ->assertSee('Project deleted!')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(0)
        ->and(Project::count())->toBe(0);
});

it('deletes nothing when the confirmation is closed', function (string $way): void {
    $before = $this->entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('time-entry.edit', $this->entry))
        ->click('@time-entry-delete')
        ->assertVisible('@modal-delete-time-entry');

    match ($way) {
        'cancel' => $page->click('@time-entry-delete-cancel'),
        'close button' => $page->click('@modal-close-delete-time-entry'),
        'escape' => $page->keys('@time-entry-delete-cancel', 'Escape'),
        'outside' => $page->page()->locator('[data-test="modal-delete-time-entry"]')->click(['position' => ['x' => 5, 'y' => 5]]),
    };

    $page->assertMissing('@modal-delete-time-entry')
        ->assertPathIs('/time-entries/'.$this->entry->id.'/edit')
        ->assertDontSee('Time deleted!')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and($this->entry->fresh()->getAttributes())->toBe($before);
})->with([
    'the Cancel button' => ['cancel'],
    'the close button' => ['close button'],
    'the Escape key' => ['escape'],
    'a click outside' => ['outside'],
]);

it('does not open the confirmation on its own after a validation error', function (): void {
    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->fill('hours', '0')
        ->fill('minutes', '0')
        ->press('@time-entry-submit')
        ->assertSeeIn('@error-hours', 'Please enter a duration.')
        ->assertMissing('@modal-delete-time-entry')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and($this->entry->fresh()->minutes)->toBe(90);
});

it('deletes with a request sent straight to the server, then gives a 404 for the same entry and deletes nothing more', function (): void {
    $kept = TimeEntry::factory()->for($this->project)->create();

    $this->actingAs($this->user)
        ->delete(route('time-entry.destroy', $this->entry))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('success', 'Time deleted!');

    $this->delete(route('time-entry.destroy', $this->entry))->assertNotFound();

    expect(TimeEntry::pluck('id')->all())->toBe([$kept->id]);
});
