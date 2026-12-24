<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Pest\Browser\Api\AwaitableWebpage;
use Pest\Browser\Api\PendingAwaitablePage;
use Pest\Browser\Api\Webpage;

/**
 * The names shown on the project cards, in the order of the page.
 *
 * @return array<int, string>
 */
function projectCardNames(AwaitableWebpage|PendingAwaitablePage|Webpage $page): array
{
    return $page->script("Array.from(document.querySelectorAll('[data-test=\"project-card\"] h2')).map((title) => title.textContent.trim())");
}

/**
 * The text of the three filters (label and counter).
 *
 * @return array<int, string>
 */
function projectFilterTexts(AwaitableWebpage|PendingAwaitablePage|Webpage $page): array
{
    return $page->script("Array.from(document.querySelectorAll('[data-test^=\"project-filter-\"]:not([data-test=\"project-filter-empty\"])')).map((link) => link.textContent.replace(/\\s+/g, ' ').trim())");
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
});

/**
 * Two active and one archived project for the user, plus projects of someone else that must never count.
 */
function seedProjectsForFilters(User $user, Client $client): void
{
    Project::factory()->for($user)->for($client)->create(['name' => 'Active One', 'created_at' => now()->subDay()]);
    Project::factory()->for($user)->for($client)->create(['name' => 'Active Two', 'created_at' => now()->subDays(2)]);
    Project::factory()->archived()->for($user)->for($client)->create(['name' => 'Archived One', 'created_at' => now()->subDays(3)]);

    $other = User::factory()->create();
    Project::factory()->for($other)->count(4)->create();
    Project::factory()->archived()->for($other)->count(5)->create();
}

it('shows only the active projects by default, with the counters of the user only', function (): void {
    seedProjectsForFilters($this->user, $this->client);

    $this->actingAs($this->user);

    $page = visit('/projects')
        ->assertCount('@project-card', 2)
        ->assertAttribute('@project-filter-active', 'aria-current', 'page')
        ->assertAttributeMissing('@project-filter-archived', 'aria-current')
        ->assertAttributeMissing('@project-filter-all', 'aria-current')
        ->assertNoJavascriptErrors();

    expect(projectCardNames($page))->toBe(['Active One', 'Active Two'])
        ->and(projectFilterTexts($page))->toBe(['Active 2', 'Archived 1', 'All 3']);
});

it('filters the list when each filter is clicked and marks the current one', function (): void {
    seedProjectsForFilters($this->user, $this->client);

    $this->actingAs($this->user);

    $page = visit('/projects')
        ->click('@project-filter-archived')
        ->assertPathIs('/projects')
        ->assertQueryStringHas('status', 'archived')
        ->assertCount('@project-card', 1)
        ->assertAttribute('@project-filter-archived', 'aria-current', 'page')
        ->assertAttributeMissing('@project-filter-active', 'aria-current')
        ->assertAttributeMissing('@project-filter-all', 'aria-current');

    expect(projectCardNames($page))->toBe(['Archived One'])
        ->and(projectFilterTexts($page))->toBe(['Active 2', 'Archived 1', 'All 3']);

    $page->click('@project-filter-all')
        ->assertQueryStringHas('status', 'all')
        ->assertCount('@project-card', 3)
        ->assertAttribute('@project-filter-all', 'aria-current', 'page')
        ->assertAttributeMissing('@project-filter-active', 'aria-current')
        ->assertAttributeMissing('@project-filter-archived', 'aria-current');

    expect(projectCardNames($page))->toBe(['Active One', 'Active Two', 'Archived One'])
        ->and(projectFilterTexts($page))->toBe(['Active 2', 'Archived 1', 'All 3']);

    $page->click('@project-filter-active')
        ->assertQueryStringMissing('status')
        ->assertCount('@project-card', 2)
        ->assertAttribute('@project-filter-active', 'aria-current', 'page')
        ->assertNoJavascriptErrors();

    expect(projectCardNames($page))->toBe(['Active One', 'Active Two']);
});

it('says there are no active projects when all of them are archived', function (): void {
    Project::factory()->archived()->for($this->user)->for($this->client)->create(['name' => 'Archived One']);
    Project::factory()->create(['name' => 'Active Of Someone Else']);

    $this->actingAs($this->user);

    visit('/projects')
        ->assertVisible('@project-filter-empty')
        ->assertSee('No active projects')
        ->assertDontSee('No projects yet')
        ->assertDontSee('No archived projects')
        ->assertMissing('@project-card')
        ->assertVisible('@project-new')
        ->assertSeeIn('@project-filter-active', '0')
        ->assertSeeIn('@project-filter-archived', '1')
        ->click('@project-filter-archived')
        ->assertCount('@project-card', 1)
        ->assertMissing('@project-filter-empty')
        ->assertNoJavascriptErrors();
});

it('says there are no archived projects when none is archived', function (): void {
    Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Active One']);
    Project::factory()->archived()->create(['name' => 'Archived Of Someone Else']);

    $this->actingAs($this->user);

    visit('/projects?status=archived')
        ->assertVisible('@project-filter-empty')
        ->assertSee('No archived projects')
        ->assertDontSee('No projects yet')
        ->assertDontSee('No active projects')
        ->assertDontSee('Archived Of Someone Else')
        ->assertMissing('@project-card')
        ->assertSeeIn('@project-filter-archived', '0')
        ->assertNoJavascriptErrors();
});

it('shows no filter as long as the user has no project', function (string $url, bool $withClient): void {
    $user = $withClient ? $this->user : User::factory()->create();

    // Projects of someone else do not make the filters appear.
    Project::factory()->create();
    Project::factory()->archived()->create();

    $this->actingAs($user);

    visit($url)
        ->assertMissing('@project-filter-active')
        ->assertMissing('@project-filter-archived')
        ->assertMissing('@project-filter-all')
        ->assertMissing('@project-filter-empty')
        ->assertMissing('@project-card')
        ->assertVisible($withClient ? '@project-empty' : '@project-no-client')
        ->assertNoJavascriptErrors();
})->with([
    'default list' => ['/projects'],
    'archived filter' => ['/projects?status=archived'],
    'all filter' => ['/projects?status=all'],
])->with([
    'with a client' => [true],
    'without a client' => [false],
]);

it('shows the active projects for an unknown or malformed filter, without a server error', function (string $query): void {
    seedProjectsForFilters($this->user, $this->client);

    $this->actingAs($this->user)
        ->get('/projects?'.$query)
        ->assertOk()
        ->assertSee('Active One')
        ->assertSee('Active Two')
        ->assertDontSee('Archived One');

    $page = visit('/projects?'.$query)
        ->assertCount('@project-card', 2)
        ->assertAttribute('@project-filter-active', 'aria-current', 'page')
        ->assertAttributeMissing('@project-filter-archived', 'aria-current')
        ->assertAttributeMissing('@project-filter-all', 'aria-current')
        ->assertNoJavascriptErrors();

    expect(projectCardNames($page))->toBe(['Active One', 'Active Two']);
})->with([
    'unknown value' => ['status=deleted'],
    'empty value' => ['status='],
    'capital letters' => ['status=ARCHIVED'],
    'a list' => ['status[]=x'],
    'a list holding a real status' => ['status[]=archived'],
    'a named list' => ['status[key]=all'],
    'HTML' => ['status=%3Cscript%3Ewindow.hacked%3D1%3C%2Fscript%3E'],
]);

it('keeps the list and its filters inside a 320 px screen without a horizontal scroll', function (string $url): void {
    Project::factory()->for($this->user)->for($this->client)->count(2)->create();
    Project::factory()->archived()->for($this->user)->for($this->client)->create(['name' => str_repeat('a', 255)]);

    $this->actingAs($this->user);

    visit($url)
        ->resize(320, 800)
        ->assertVisible('@project-filter-active')
        ->assertVisible('@project-filter-archived')
        ->assertVisible('@project-filter-all')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        // Each filter is fully inside the screen.
        ->assertScript("['active', 'archived', 'all'].every((status) => { const box = document.querySelector('[data-test=\"project-filter-' + status + '\"]').getBoundingClientRect(); return box.left >= 0 && box.right <= window.innerWidth; })", true)
        ->assertNoJavascriptErrors();
})->with([
    'default list' => ['/projects'],
    'archived filter' => ['/projects?status=archived'],
    'all filter' => ['/projects?status=all'],
]);

it('brings an archived project back into the default list once it is restored', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Round Trip']);

    $this->actingAs($this->user);

    visit(route('project.show', $project))
        ->press('@project-archive')
        ->assertSee('Project archived!')
        ->click('@project-back')
        ->assertSee('No active projects')
        ->click('@project-filter-archived')
        ->assertSeeIn('@project-card', 'Round Trip')
        ->click('@project-card')
        ->press('@project-restore')
        ->assertSee('Project restored!')
        ->click('@project-back')
        ->assertSeeIn('@project-card', 'Round Trip')
        ->assertSeeIn('@project-filter-archived', '0')
        ->assertNoJavascriptErrors();
});
