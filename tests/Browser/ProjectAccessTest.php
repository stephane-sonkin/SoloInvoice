<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    $this->owner = User::factory()->create();

    $this->client = Client::factory()->for($this->owner)->create(['name' => 'Owner Client']);

    $this->project = Project::factory()->for($this->owner)->for($this->client)->create([
        'name' => 'Owner Project',
        'description' => 'Owner secret description',
        'hourly_rate' => 9900,
    ]);
});

it('redirects a guest to the login page and creates nothing', function (string $method, string $route, bool $forProject, bool $withData): void {
    $url = $forProject ? route($route, $this->project) : route($route);

    $data = $withData
        ? ['client_id' => (string) $this->client->id, 'name' => 'Guest Project']
        : [];

    $this->call($method, $url, $data)
        ->assertRedirect('/login');

    expect(Project::count())->toBe(1)
        ->and($this->project->fresh())
        ->name->toBe('Owner Project')
        ->description->toBe('Owner secret description');
})->with([
    'list' => ['GET', 'project.index', false, false],
    'create' => ['POST', 'project.store', false, true],
    'show' => ['GET', 'project.show', true, false],
]);

it('sends a guest who visits the project pages in the browser to the login page', function (): void {
    visit('/projects')->assertPathIs('/login');
    visit('/projects/'.$this->project->slug)->assertPathIs('/login');
});

it('gives a 404 to a user who opens the project of another user and reveals nothing', function (): void {
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->get(route('project.show', $this->project))
        ->assertNotFound()
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner secret description')
        ->assertDontSee('Owner Client');

    expect(Project::count())->toBe(1)
        ->and($this->project->fresh())
        ->user_id->toBe($this->owner->id)
        ->name->toBe('Owner Project');
});

it('does not show the details of a project of another user in the browser', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/projects/'.$this->project->slug)
        ->assertSee('Page not found')
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner secret description')
        ->assertDontSee('Owner Client')
        ->assertDontSee('$99.00');
});

it('gives the same 404 page for a project that does not exist and for the project of another user', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (['/projects/does-not-exist', '/projects/'.$this->project->slug] as $url) {
        $this->get($url)
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertDontSee('Owner Project')
            ->assertDontSee('Owner secret description');
    }
});

it('refuses in the project policy to work with the project of another user', function (): void {
    $intruder = User::factory()->create();

    expect($intruder->cannot('workWith', $this->project))->toBeTrue()
        ->and($this->owner->can('workWith', $this->project))->toBeTrue();
});

it('creates the project for the logged in user even when another user id is sent', function (): void {
    $intruder = User::factory()->create();
    $intruderClient = Client::factory()->for($intruder)->create();

    $this->actingAs($intruder)
        ->post(route('project.store'), [
            'client_id' => (string) $intruderClient->id,
            'name' => 'Intruder Project',
            'user_id' => $this->owner->id,
        ])
        ->assertRedirect(route('project.index'));

    expect($intruder->projects()->count())->toBe(1)
        ->and($this->owner->projects()->count())->toBe(1)
        ->and($this->owner->projects()->firstOrFail()->name)->toBe('Owner Project');
});

it('does not list the projects of another user to a logged in user', function (): void {
    $intruder = User::factory()->create();
    Client::factory()->for($intruder)->create();

    $this->actingAs($intruder)
        ->get('/projects')
        ->assertOk()
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner Client');
});

it('redirects a guest who updates, archives, restores or deletes a project to the login page and changes nothing', function (string $method, string $route, array $data, string $current): void {
    $this->project->update(['status' => $current]);
    $before = $this->project->fresh()->getAttributes();

    if ($route === 'project.update') {
        $data['client_id'] = (string) $this->client->id;
    }

    $this->call($method, route($route, $this->project), $data)
        ->assertRedirect('/login')
        ->assertSessionMissing('success');

    expect(Project::count())->toBe(1)
        ->and($this->project->fresh()->getAttributes())->toBe($before);
})->with([
    'update' => ['PATCH', 'project.update', ['name' => 'Guest Project'], 'active'],
    'archive' => ['PATCH', 'project.status.update', ['status' => 'archived'], 'active'],
    'restore' => ['PATCH', 'project.status.update', ['status' => 'active'], 'archived'],
    'delete' => ['DELETE', 'project.destroy', [], 'active'],
]);

/**
 * The data sent is valid (with a client of the intruder), so that only the ownership of the
 * project can stop the request. Invalid data must give the same 404, not validation errors.
 */
it('gives a 404 to a user who updates, archives, restores or deletes the project of another user and changes nothing', function (string $method, string $route, array $data, string $current): void {
    $this->project->update(['status' => $current]);
    $before = $this->project->fresh()->getAttributes();

    $intruder = User::factory()->create();
    $intruderClient = Client::factory()->for($intruder)->create();

    if (($data['name'] ?? '') !== '') {
        $data['client_id'] = (string) $intruderClient->id;
    }

    $this->actingAs($intruder)
        ->call($method, route($route, $this->project), $data)
        ->assertNotFound()
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success')
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner secret description');

    expect(Project::count())->toBe(1)
        ->and($this->project->fresh()->getAttributes())->toBe($before)
        ->and($intruder->projects()->count())->toBe(0);
})->with([
    'update with valid data' => ['PATCH', 'project.update', ['name' => 'Hijacked'], 'active'],
    'update with invalid data' => ['PATCH', 'project.update', ['name' => ''], 'active'],
    'archive' => ['PATCH', 'project.status.update', ['status' => 'archived'], 'active'],
    'restore' => ['PATCH', 'project.status.update', ['status' => 'active'], 'archived'],
    'unknown status' => ['PATCH', 'project.status.update', ['status' => 'deleted'], 'active'],
    'delete' => ['DELETE', 'project.destroy', [], 'active'],
]);

it('only touches the project of the logged in user when two users have the same address', function (string $method, string $route, array $data): void {
    $other = User::factory()->create();
    $otherClient = Client::factory()->for($other)->create();
    $otherProject = Project::factory()->for($other)->for($otherClient)->create(['name' => 'Owner Project']);

    expect($otherProject->slug)->toBe($this->project->slug);

    $ownerBefore = $this->project->fresh()->getAttributes();
    $otherBefore = $otherProject->fresh()->getAttributes();

    if ($route === 'project.update') {
        $data['client_id'] = (string) $otherClient->id;
    }

    $this->actingAs($other)
        ->call($method, route($route, $otherProject), $data)
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    expect($this->project->fresh()->getAttributes())->toBe($ownerBefore)
        ->and($otherProject->fresh()?->getAttributes())->not->toBe($otherBefore);
})->with([
    'update' => ['PATCH', 'project.update', ['name' => 'Renamed']],
    'archive' => ['PATCH', 'project.status.update', ['status' => 'archived']],
    'delete' => ['DELETE', 'project.destroy', []],
]);
