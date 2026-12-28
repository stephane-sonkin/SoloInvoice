<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;
use Illuminate\Support\Facades\Gate;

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

/**
 * A time entry of the owner, to try to read, change or delete.
 */
function ownerTimeEntry(Project $project): TimeEntry
{
    return TimeEntry::factory()->for($project)->create(['description' => 'Secret owner work', 'minutes' => 60]);
}

it('redirects a guest to the login page and leaves the entry as it is', function (string $method, string $route): void {
    $entry = ownerTimeEntry($this->project);
    $before = $entry->fresh()->getAttributes();

    $this->call($method, route($route, $entry), $method === 'PATCH' ? $this->data : [])
        ->assertRedirect('/login')
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(1)
        ->and($entry->fresh()->getAttributes())->toBe($before);
})->with([
    'Edit time page' => ['GET', 'time-entry.edit'],
    'saving a correction' => ['PATCH', 'time-entry.update'],
    'deleting' => ['DELETE', 'time-entry.destroy'],
]);

it('sends a guest who opens the Edit time page in the browser to the login page', function (): void {
    $entry = ownerTimeEntry($this->project);

    visit(route('time-entry.edit', $entry))
        ->assertPathIs('/login')
        ->assertDontSee('Secret owner work')
        ->assertDontSee('Owner Project');
});

it('gives a 404 for the time entry of another user, reveals nothing and changes nothing', function (string $method, string $route, bool $valid, ProjectStatus $status): void {
    $entry = ownerTimeEntry($this->project);
    $this->project->update(['status' => $status]);
    $before = $entry->fresh()->getAttributes();
    $intruder = User::factory()->create();

    $data = $method === 'PATCH' ? ($valid ? $this->data : ['hours' => '99']) : [];

    $this->actingAs($intruder)
        ->call($method, route($route, $entry), $data)
        ->assertNotFound()
        ->assertSessionHasNoErrors()
        ->assertSessionMissing('success')
        ->assertSessionMissing('error')
        ->assertDontSee('Secret owner work')
        ->assertDontSee('Owner Project')
        ->assertDontSee('Owner Client');

    expect(TimeEntry::count())->toBe(1)
        ->and($entry->fresh()->getAttributes())->toBe($before);
})->with([
    'Edit time page' => ['GET', 'time-entry.edit', true, ProjectStatus::Active],
    'Edit time page, archived project' => ['GET', 'time-entry.edit', true, ProjectStatus::Archived],
    'saving valid data' => ['PATCH', 'time-entry.update', true, ProjectStatus::Active],
    'saving invalid data' => ['PATCH', 'time-entry.update', false, ProjectStatus::Active],
    'saving on an archived project' => ['PATCH', 'time-entry.update', true, ProjectStatus::Archived],
    'deleting' => ['DELETE', 'time-entry.destroy', true, ProjectStatus::Active],
    'deleting on an archived project' => ['DELETE', 'time-entry.destroy', true, ProjectStatus::Archived],
]);

it('gives a 404 and changes nothing for an address that designates no entry', function (string $method, string $address, string $key): void {
    $entry = ownerTimeEntry($this->project);
    $before = $entry->fresh()->getAttributes();

    // "{id}abc" starts with the id of a real entry: MySQL would compare it as that number.
    $url = str_replace('{key}', str_replace('{id}', (string) $entry->id, $key), $address);

    $this->actingAs($this->owner)
        ->call($method, $url, $method === 'PATCH' ? $this->data : [])
        ->assertNotFound()
        ->assertSessionMissing('success')
        ->assertDontSee('Secret owner work');

    expect(TimeEntry::count())->toBe(1)
        ->and($entry->fresh()->getAttributes())->toBe($before);
})->with([
    'Edit time page' => ['GET', '/time-entries/{key}/edit'],
    'saving a correction' => ['PATCH', '/time-entries/{key}'],
    'deleting' => ['DELETE', '/time-entries/{key}'],
])->with([
    'an entry that does not exist' => ['999999'],
    'letters' => ['abc'],
    'an id followed by letters' => ['{id}abc'],
]);

it('refuses the other methods on an entry with a 405 and changes nothing', function (string $method, string $suffix): void {
    $entry = ownerTimeEntry($this->project);
    $before = $entry->fresh()->getAttributes();

    $this->actingAs($this->owner)
        ->call($method, '/time-entries/'.$entry->id.$suffix, $this->data)
        ->assertMethodNotAllowed();

    expect(TimeEntry::count())->toBe(1)
        ->and($entry->fresh()->getAttributes())->toBe($before);
})->with([
    'PUT on the saving address' => ['PUT', ''],
    'POST on the saving address' => ['POST', ''],
    'DELETE on the Edit time page' => ['DELETE', '/edit'],
]);

// No page lives at this address: the fallback route answers GET with a 404.
it('gives a 404 when the address that saves a correction is opened as a page', function (): void {
    $entry = ownerTimeEntry($this->project);

    $this->actingAs($this->owner)
        ->get('/time-entries/'.$entry->id)
        ->assertNotFound()
        ->assertDontSee('Secret owner work');
});

it('lets only the owner of an entry work with it', function (): void {
    $entry = ownerTimeEntry($this->project);

    expect(Gate::forUser($this->owner)->allows('workWith', $entry))->toBeTrue()
        ->and(Gate::forUser(User::factory()->create())->allows('workWith', $entry))->toBeFalse();
});
