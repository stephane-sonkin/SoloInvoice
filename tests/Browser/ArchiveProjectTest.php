<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\ProjectStatus;
use Illuminate\Support\Arr;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);

    $this->project = Project::factory()->for($this->user)->for($this->client)->create([
        'name' => 'Seasonal Job',
        'description' => 'Comes back every year.',
        'hourly_rate' => 8500,
    ]);
});

it('archives then restores a project with the buttons, without touching anything else', function (): void {
    $neighbour = Project::factory()->for($this->user)->for($this->client)->create();
    $foreign = Project::factory()->create(['name' => 'Seasonal Job']);

    $untouchedFields = Arr::except($this->project->fresh()->getAttributes(), ['status', 'updated_at']);
    $neighbourBefore = $neighbour->fresh()->getAttributes();
    $foreignBefore = $foreign->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project))
        ->assertSeeIn('@project-status', 'Active')
        ->assertVisible('@project-archive')
        ->assertMissing('@project-restore')
        ->press('@project-archive')
        ->assertSee('Project archived!')
        ->assertPathIs('/projects/seasonal-job')
        ->assertSeeIn('@project-status', 'Archived')
        ->assertVisible('@project-restore')
        ->assertMissing('@project-archive')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Archived)
        ->and(Arr::except($this->project->fresh()->getAttributes(), ['status', 'updated_at']))->toBe($untouchedFields)
        ->and($neighbour->fresh()->getAttributes())->toBe($neighbourBefore)
        ->and($foreign->fresh()->getAttributes())->toBe($foreignBefore);

    $page->press('@project-restore')
        ->assertSee('Project restored!')
        ->assertPathIs('/projects/seasonal-job')
        ->assertSeeIn('@project-status', 'Active')
        ->assertVisible('@project-archive')
        ->assertMissing('@project-restore')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Active)
        ->and(Arr::except($this->project->fresh()->getAttributes(), ['status', 'updated_at']))->toBe($untouchedFields)
        ->and($neighbour->fresh()->getAttributes())->toBe($neighbourBefore)
        ->and($foreign->fresh()->getAttributes())->toBe($foreignBefore)
        ->and(Project::count())->toBe(3);
});

it('only changes the status, even when other fields are sent with it', function (): void {
    $intruder = User::factory()->create();
    $untouchedFields = Arr::except($this->project->fresh()->getAttributes(), ['status', 'updated_at']);

    $this->actingAs($this->user)
        ->patch(route('project.status.update', $this->project), [
            'status' => 'archived',
            'name' => 'Hijacked',
            'slug' => 'hijacked',
            'description' => 'Hijacked',
            'hourly_rate' => '1',
            'client_id' => Client::factory()->for($this->user)->create()->id,
            'user_id' => $intruder->id,
        ])
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHas('success', 'Project archived!');

    expect($this->project->fresh()->status)->toBe(ProjectStatus::Archived)
        ->and(Arr::except($this->project->fresh()->getAttributes(), ['status', 'updated_at']))->toBe($untouchedFields);
});

it('rejects a missing or unknown status sent straight to the server and changes nothing', function (array $data, string $message, ProjectStatus $current): void {
    $this->project->update(['status' => $current]);
    $before = $this->project->fresh()->getAttributes();
    $showUrl = route('project.show', $this->project);

    $this->actingAs($this->user)
        ->from($showUrl)
        ->patch(route('project.status.update', $this->project), $data)
        ->assertRedirect($showUrl)
        ->assertSessionHasErrors(['status' => $message])
        ->assertSessionMissing('success');

    expect($this->project->fresh()->getAttributes())->toBe($before);
})->with([
    'no status' => [[], 'The status field is required.'],
    'empty status' => [['status' => ''], 'The status field is required.'],
    'unknown status' => [['status' => 'deleted'], 'The selected status is invalid.'],
    'status with a capital letter' => [['status' => 'Archived'], 'The selected status is invalid.'],
    'status sent as a list' => [['status' => ['archived']], 'The selected status is invalid.'],
])->with([
    'on an active project' => [ProjectStatus::Active],
    'on an archived project' => [ProjectStatus::Archived],
]);

it('shows the status error on the page without opening the edit window and changes nothing', function (string $forgedValue, string $message): void {
    $before = $this->project->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project));
    $page->script("document.querySelector('input[name=\"status\"]').value = '{$forgedValue}';");

    $page->press('@project-archive')
        ->assertSeeIn('@error-status', $message)
        ->assertPathIs('/projects/seasonal-job')
        ->assertSeeIn('@project-status', 'Active')
        ->assertMissing('@modal-edit-project')
        ->assertMissing('@modal-delete-project')
        ->assertDontSee('Project archived!')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->getAttributes())->toBe($before);
})->with([
    'missing status' => ['', 'The status field is required.'],
    'unknown status' => ['deleted', 'The selected status is invalid.'],
]);

it('keeps the three buttons of the project page inside a 320 px screen without a horizontal scroll', function (ProjectStatus $status, string $statusButton, string $name): void {
    $this->project->update(['status' => $status, 'name' => $name]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->resize(320, 800)
        ->assertVisible('@project-edit')
        ->assertVisible($statusButton)
        ->assertVisible('@project-delete')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        // Each of the three buttons is fully inside the screen.
        ->assertScript("['project-edit', '{$statusButton}', 'project-delete'].every((name) => { const box = document.querySelector('[data-test=\"' + name.replace('@', '') + '\"]').getBoundingClientRect(); return box.left >= 0 && box.right <= window.innerWidth; })", true)
        ->assertNoJavascriptErrors();
})->with([
    'active project' => [ProjectStatus::Active, '@project-archive'],
    'archived project' => [ProjectStatus::Archived, '@project-restore'],
])->with([
    'short name' => ['Seasonal Job'],
    'very long name without spaces' => [str_repeat('a', 255)],
]);
