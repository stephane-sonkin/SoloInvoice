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
