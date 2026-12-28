<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create();
    $this->project = Project::factory()->archived()->for($this->user)->for($this->client)->create(['name' => 'Old Project']);
});

it('has no Log time button on an archived project but still shows its time', function (): void {
    TimeEntry::factory()->for($this->project)->create(['description' => 'Work from before', 'minutes' => 75]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertMissing('@project-log-time')
        ->assertSeeIn('@time-entry-description', 'Work from before')
        ->assertSeeIn('@project-time-total', '1 h 15 min')
        ->assertNoJavascriptErrors();
});

it('sends the Log time page of an archived project back to the project with a message', function (): void {
    $this->actingAs($this->user);

    visit('/projects/old-project/time/create')
        ->assertPathIs('/projects/old-project')
        ->assertSeeIn('@flash-error', 'This project is archived. Restore it to log time.')
        ->assertMissing('@time-entry-form')
        ->assertNoJavascriptErrors();

    $this->get(route('time-entry.create', $this->project))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project is archived. Restore it to log time.');

    expect(TimeEntry::count())->toBe(0);
});

it('refuses time sent straight to an archived project, with the archive message even for invalid data', function (array $data): void {
    $this->actingAs($this->user)
        ->from(route('time-entry.create', $this->project))
        ->post(route('time-entry.store', $this->project), $data)
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project is archived. Restore it to log time.')
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(0);

    $this->get(route('project.show', $this->project))
        ->assertSee('This project is archived. Restore it to log time.');
})->with([
    'valid data' => [['worked_on' => '2026-01-15', 'hours' => '1', 'description' => 'Sneaky work', 'billable' => '1']],
    'no data at all' => [[]],
    'invalid data' => [['worked_on' => '2999-01-01', 'hours' => '25', 'minutes' => '99', 'description' => '', 'billable' => 'maybe']],
]);

it('refuses the form that was opened before the project was archived', function (): void {
    $this->project->update(['status' => ProjectStatus::Active]);

    $this->actingAs($this->user);

    $page = visit(route('time-entry.create', $this->project))
        ->fill('hours', '1')
        ->fill('description', 'Too late');

    $this->project->update(['status' => ProjectStatus::Archived]);

    $page->press('@time-entry-submit')
        ->assertPathIs('/projects/old-project')
        ->assertSeeIn('@flash-error', 'This project is archived. Restore it to log time.')
        ->assertDontSee('Too late')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(0);
});

it('lets time be logged again once the project is restored', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertMissing('@project-log-time')
        ->click('@project-restore')
        ->assertVisible('@project-log-time')
        ->click('@project-log-time')
        ->fill('hours', '1')
        ->fill('description', 'Back to work')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertSeeIn('@time-entry-description', 'Back to work')
        ->assertNoJavascriptErrors();

    expect($this->project->timeEntries()->count())->toBe(1);
});

it('has no Edit link on the time of an archived project', function (): void {
    TimeEntry::factory()->for($this->project)->create(['description' => 'Work from before']);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertSeeIn('@time-entry-description', 'Work from before')
        ->assertMissing('@time-entry-edit')
        ->assertNoJavascriptErrors();
});

it('sends the Edit time page of an archived project back to the project with a message', function (): void {
    $entry = TimeEntry::factory()->for($this->project)->create();
    $before = $entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $entry))
        ->assertPathIs('/projects/old-project')
        ->assertSeeIn('@flash-error', 'This project is archived. Restore it to change its time.')
        ->assertMissing('@time-entry-form')
        ->assertMissing('@time-entry-delete')
        ->assertNoJavascriptErrors();

    $this->get(route('time-entry.edit', $entry))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project is archived. Restore it to change its time.');

    expect($entry->fresh()->getAttributes())->toBe($before);
});

it('refuses a correction sent straight to an archived project, with the archive message even for invalid data', function (array $data): void {
    $entry = TimeEntry::factory()->for($this->project)->create(['minutes' => 75, 'description' => 'Work from before']);
    $before = $entry->fresh()->getAttributes();

    $this->actingAs($this->user)
        ->from(route('time-entry.edit', $entry))
        ->patch(route('time-entry.update', $entry), $data)
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project is archived. Restore it to change its time.')
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success');

    expect($entry->fresh()->getAttributes())->toBe($before)
        ->and(TimeEntry::count())->toBe(1);

    $this->get(route('project.show', $this->project))
        ->assertSee('This project is archived. Restore it to change its time.');
})->with([
    'valid data' => [['worked_on' => '2026-01-15', 'hours' => '2', 'description' => 'Sneaky change', 'billable' => '1']],
    'no data at all' => [[]],
    'invalid data' => [['worked_on' => '2999-01-01', 'hours' => '25', 'minutes' => '99', 'description' => '', 'billable' => 'maybe']],
]);

it('refuses a deletion sent straight to an archived project', function (): void {
    $entry = TimeEntry::factory()->for($this->project)->create();

    $this->actingAs($this->user)
        ->delete(route('time-entry.destroy', $entry))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project is archived. Restore it to change its time.')
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::find($entry->id))->not->toBeNull();
});

it('refuses the edit page that was opened before the project was archived', function (string $action): void {
    $this->project->update(['status' => ProjectStatus::Active]);
    $entry = TimeEntry::factory()->for($this->project)->create(['description' => 'Before archiving', 'minutes' => 60]);
    $before = $entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('time-entry.edit', $entry));

    match ($action) {
        'save' => $page->fill('description', 'Too late'),
        'delete' => $page->click('@time-entry-delete'),
    };

    $this->project->update(['status' => ProjectStatus::Archived]);

    $page->press($action === 'save' ? '@time-entry-submit' : '@time-entry-delete-confirm')
        ->assertPathIs('/projects/old-project')
        ->assertSeeIn('@flash-error', 'This project is archived. Restore it to change its time.')
        ->assertSeeIn('@time-entry-description', 'Before archiving')
        ->assertDontSee('Too late')
        ->assertNoJavascriptErrors();

    expect($entry->fresh()->getAttributes())->toBe($before)
        ->and(TimeEntry::count())->toBe(1);
})->with([
    'saving a correction' => ['save'],
    'confirming a deletion' => ['delete'],
]);

it('lets time be corrected and deleted once the project is restored', function (): void {
    $entry = TimeEntry::factory()->for($this->project)->create(['description' => 'Work from before', 'minutes' => 60]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertMissing('@time-entry-edit')
        ->click('@project-restore')
        ->click('@time-entry-edit')
        ->fill('description', 'Corrected after restore')
        ->press('@time-entry-submit')
        ->assertSee('Time updated!')
        ->assertSeeIn('@time-entry-description', 'Corrected after restore')
        ->click('@time-entry-edit')
        ->click('@time-entry-delete')
        ->click('@time-entry-delete-confirm')
        ->assertSee('Time deleted!')
        ->assertSee('No time logged yet')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::find($entry->id))->toBeNull();
});
