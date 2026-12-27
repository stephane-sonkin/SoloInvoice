<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;

beforeEach(function (): void {
    $this->owner = User::factory()->create();
    $this->client = Client::factory()->for($this->owner)->create(['name' => 'Owner Client']);
    $this->project = Project::factory()->for($this->owner)->for($this->client)->create(['name' => 'Owner Project']);

    $this->data = [
        'worked_on' => '2026-01-15',
        'hours' => '1',
        'minutes' => '0',
        'description' => 'Intruder work',
        'billable' => '1',
    ];
});

it('redirects a guest to the login page and saves nothing', function (string $method, string $route): void {
    $this->call($method, route($route, $this->project), $method === 'POST' ? $this->data : [])
        ->assertRedirect('/login')
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(0);
})->with([
    'Log time page' => ['GET', 'time-entry.create'],
    'saving time' => ['POST', 'time-entry.store'],
]);

it('sends a guest who opens the Log time page in the browser to the login page', function (): void {
    visit('/projects/owner-project/time/create')
        ->assertPathIs('/login')
        ->assertDontSee('Owner Project');
});

it('gives a 404 for the project of another user, reveals nothing and saves nothing', function (string $method, string $route, bool $valid, ProjectStatus $status): void {
    $this->project->update(['status' => $status]);
    $intruder = User::factory()->create();

    $data = $method === 'POST' ? ($valid ? $this->data : ['hours' => '99']) : [];

    $this->actingAs($intruder)
        ->call($method, route($route, $this->project), $data)
        ->assertNotFound()
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success')
        ->assertSessionMissing('error')
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner Client');

    expect(TimeEntry::count())->toBe(0);
})->with([
    'Log time page' => ['GET', 'time-entry.create', true, ProjectStatus::Active],
    'Log time page, archived project' => ['GET', 'time-entry.create', true, ProjectStatus::Archived],
    'saving valid data' => ['POST', 'time-entry.store', true, ProjectStatus::Active],
    'saving invalid data' => ['POST', 'time-entry.store', false, ProjectStatus::Active],
    'saving on an archived project' => ['POST', 'time-entry.store', true, ProjectStatus::Archived],
]);

it('gives a 404 and saves nothing for a project that does not exist', function (string $method, string $url): void {
    $this->actingAs($this->owner)
        ->call($method, $url, $method === 'POST' ? $this->data : [])
        ->assertNotFound();

    expect(TimeEntry::count())->toBe(0);
})->with([
    'Log time page' => ['GET', '/projects/does-not-exist/time/create'],
    'saving time' => ['POST', '/projects/does-not-exist/time'],
]);

it('gives a 404 when the address that saves time is opened as a page', function (): void {
    $this->actingAs($this->owner)
        ->get('/projects/owner-project/time')
        ->assertNotFound();

    expect(TimeEntry::count())->toBe(0);
});

// The framework answers 405 to the other methods: the address exists, but not for them.
it('refuses the other methods with a 405 and saves nothing', function (string $method, string $url): void {
    $this->actingAs($this->owner)
        ->call($method, $url, $this->data)
        ->assertMethodNotAllowed();

    expect(TimeEntry::count())->toBe(0);
})->with([
    'PUT on the saving address' => ['PUT', '/projects/owner-project/time'],
    'PATCH on the saving address' => ['PATCH', '/projects/owner-project/time'],
    'DELETE on the saving address' => ['DELETE', '/projects/owner-project/time'],
    'POST on the Log time page' => ['POST', '/projects/owner-project/time/create'],
]);
