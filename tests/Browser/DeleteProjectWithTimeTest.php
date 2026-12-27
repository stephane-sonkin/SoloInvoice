<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create();
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Busy Project']);
});

it('refuses to delete a project with logged time, says why and keeps everything', function (ProjectStatus $status): void {
    $this->project->update(['status' => $status]);
    $entry = TimeEntry::factory()->for($this->project)->create(['description' => 'Hours to keep']);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-delete')
        ->assertVisible('@modal-delete-project')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects/busy-project')
        ->assertSeeIn('@flash-error', 'This project has logged time and cannot be deleted. Archive it instead.')
        ->assertSeeIn('@time-entry-description', 'Hours to keep')
        ->assertMissing('@flash-success')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh())->not->toBeNull()
        ->and($entry->fresh())->not->toBeNull()
        ->and(Project::count())->toBe(1)
        ->and(TimeEntry::count())->toBe(1);
})->with([
    'active' => [ProjectStatus::Active],
    'archived' => [ProjectStatus::Archived],
]);

it('refuses the deletion of a project with logged time when the request is sent straight to the server', function (): void {
    $entry = TimeEntry::factory()->for($this->project)->create();

    $this->actingAs($this->user)
        ->delete(route('project.destroy', $this->project))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('error', 'This project has logged time and cannot be deleted. Archive it instead.')
        ->assertSessionMissing('success');

    expect($this->project->fresh())->not->toBeNull()
        ->and($entry->fresh())->not->toBeNull();
});

it('still deletes a project without time when another project has some', function (): void {
    $empty = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Empty Project']);
    $entry = TimeEntry::factory()->for($this->project)->create();

    $this->actingAs($this->user);

    visit(route('project.show', $empty))
        ->click('@project-delete')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects')
        ->assertSee('Project deleted!')
        ->assertDontSee('Empty Project')
        ->assertNoJavascriptErrors();

    expect($empty->fresh())->toBeNull()
        ->and($this->project->fresh())->not->toBeNull()
        ->and($entry->fresh())->not->toBeNull();
});

it('has a database that refuses to delete a project that has time, even without the application check', function (): void {
    $entry = TimeEntry::factory()->for($this->project)->create();

    expect(fn (): ?bool => $this->project->delete())->toThrow(QueryException::class);

    expect(Project::find($this->project->id))->not->toBeNull()
        ->and($entry->fresh())->not->toBeNull();
});
