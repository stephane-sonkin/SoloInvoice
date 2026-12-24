<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);

    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Project To Delete']);
});

it('asks for a confirmation before deleting and deletes only that project', function (): void {
    $keptProject = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Project To Keep']);
    // Same name, so the same address, but it belongs to someone else.
    $foreignProject = Project::factory()->create(['name' => 'Project To Delete']);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertMissing('@modal-delete-project')
        ->click('@project-delete')
        ->assertVisible('@modal-delete-project')
        ->assertSeeIn('@modal-delete-project', 'Delete this project?')
        ->assertSeeIn('@modal-delete-project', 'Project To Delete')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects')
        ->assertSee('Project deleted!')
        ->assertCount('@project-card', 1)
        ->assertSeeIn('@project-card', 'Project To Keep')
        ->assertDontSee('Project To Delete')
        ->assertNoJavascriptErrors();

    expect(Project::find($this->project->id))->toBeNull()
        ->and(Project::find($keptProject->id))->not->toBeNull()
        ->and(Project::find($foreignProject->id))->not->toBeNull()
        ->and(Project::count())->toBe(2)
        ->and(Client::find($this->client->id))->not->toBeNull()
        ->and($this->user->clients()->count())->toBe(1);

    $this->get('/projects/project-to-delete')->assertNotFound();
});

it('deletes an archived project', function (): void {
    $archived = Project::factory()->archived()->for($this->user)->for($this->client)->create(['name' => 'Archived To Delete']);

    $this->actingAs($this->user);

    visit(route('project.show', $archived))
        ->click('@project-delete')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects')
        ->assertSee('Project deleted!')
        ->assertDontSee('Archived To Delete')
        ->assertNoJavascriptErrors();

    expect(Project::find($archived->id))->toBeNull()
        ->and(Project::find($this->project->id))->not->toBeNull()
        ->and(Client::find($this->client->id))->not->toBeNull();
});

it('shows the empty list after the last project is deleted and keeps its client', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-delete')
        ->click('@project-delete-confirm')
        ->assertPathIs('/projects')
        ->assertSee('Project deleted!')
        ->assertSee('No projects yet')
        ->assertMissing('@project-filter-active')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(0)
        ->and(Client::find($this->client->id))->not->toBeNull();
});

it('deletes nothing when the confirmation is closed', function (string $way): void {
    $before = $this->project->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project))
        ->click('@project-delete')
        ->assertVisible('@modal-delete-project');

    match ($way) {
        'cancel' => $page->click('@project-delete-cancel'),
        'close button' => $page->click('@modal-close-delete-project'),
        'escape' => $page->keys('@project-delete-cancel', 'Escape'),
    };

    $page->assertMissing('@modal-delete-project')
        ->assertPathIs('/projects/project-to-delete')
        ->assertSeeIn('main > div h1', 'Project To Delete')
        ->assertDontSee('Project deleted!')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(1)
        ->and($this->project->fresh()->getAttributes())->toBe($before);
})->with([
    'the Cancel button' => ['cancel'],
    'the close button' => ['close button'],
    'the Escape key' => ['escape'],
]);

it('shows the name of a project containing HTML as plain text in the confirmation', function (): void {
    $name = '<script>window.hacked = 1</script><img src=x onerror="window.hacked = 2">';
    $this->project->update(['name' => $name]);

    $this->actingAs($this->user)
        ->get(route('project.show', $this->project))
        ->assertOk()
        ->assertDontSee('<script>window.hacked = 1</script>', false)
        ->assertDontSee('<img src=x onerror="window.hacked = 2">', false)
        ->assertSee('&lt;script&gt;window.hacked = 1&lt;/script&gt;', false);

    visit(route('project.show', $this->project))
        ->click('@project-delete')
        ->assertSeeIn('@modal-delete-project', $name)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(1);
});
