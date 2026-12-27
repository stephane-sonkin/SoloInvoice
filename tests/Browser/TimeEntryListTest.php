<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

const TIME_ENTRY_DESCRIPTIONS = "Array.from(document.querySelectorAll('[data-test=\"time-entry-description\"]')).map((line) => line.textContent.trim())";

const HIGHLIGHTED_TIME_ENTRIES = "Array.from(document.querySelectorAll('[data-test=\"time-entry\"].row-new [data-test=\"time-entry-description\"]')).map((line) => line.textContent.trim())";

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
});

it('lists the time from the latest date to the oldest, then from the last created', function (): void {
    foreach ([
        'Middle' => '2026-03-10',
        'Latest, created first' => '2026-03-12',
        'Oldest' => '2026-03-01',
        'Latest, created second' => '2026-03-12',
    ] as $description => $date) {
        TimeEntry::factory()->for($this->project)->create(['description' => $description, 'worked_on' => $date]);
    }

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project))->assertCount('@time-entry', 4);

    expect($page->script(TIME_ENTRY_DESCRIPTIONS))
        ->toBe(['Latest, created second', 'Latest, created first', 'Middle', 'Oldest']);

    $page->assertNoJavascriptErrors();
});

it('writes a duration in a readable way on the line and in the total', function (int $minutes, string $expected): void {
    TimeEntry::factory()->for($this->project)->create(['minutes' => $minutes]);

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project));

    expect(trim((string) $page->text('@time-entry-duration')))->toBe($expected)
        ->and(trim(preg_replace('/\s+/', ' ', (string) $page->text('@project-time-total'))))->toBe('Total: '.$expected);
})->with([
    '45 min' => [45, '45 min'],
    '1 h' => [60, '1 h'],
    '1 h 30 min' => [90, '1 h 30 min'],
]);

it('adds up all the time of the project, billable or not, beyond 24 hours', function (): void {
    TimeEntry::factory()->for($this->project)->create(['minutes' => 1440]);
    TimeEntry::factory()->for($this->project)->create(['minutes' => 60]);
    TimeEntry::factory()->nonBillable()->for($this->project)->create(['minutes' => 30]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertSeeIn('@project-time-total', '25 h 30 min')
        ->assertCount('@time-entry', 3)
        ->assertCount('@time-entry-non-billable', 1);
});

it('shows an empty list with a total of zero', function (bool $archived, string $message): void {
    if ($archived) {
        $this->project->update(['status' => 'archived']);
    }

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertSeeIn('@time-entry-empty', 'No time logged yet')
        ->assertSeeIn('@time-entry-empty', $message)
        ->assertSeeIn('@project-time-total', '0 min')
        ->assertMissing('@time-entry')
        ->assertNoJavascriptErrors();
})->with([
    'active project' => [false, 'The time you log on this project will show up here.'],
    'archived project' => [true, 'This project is archived, so no new time can be added.'],
]);

it('shows and counts only the time of the project', function (): void {
    TimeEntry::factory()->for($this->project)->create(['description' => 'Mine here', 'minutes' => 30]);

    $sameUserProject = Project::factory()->for($this->user)->for($this->client)->create();
    TimeEntry::factory()->for($sameUserProject)->create(['description' => 'Another project', 'minutes' => 120]);

    $foreignProject = Project::factory()->create(['name' => 'Website Redesign']);
    TimeEntry::factory()->for($foreignProject)->create(['description' => 'Another user', 'minutes' => 240]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertCount('@time-entry', 1)
        ->assertSee('Mine here')
        ->assertDontSee('Another project')
        ->assertDontSee('Another user')
        ->assertSeeIn('@project-time-total', '30 min');
});

it('highlights only the new line, even lower in the list, and no longer after a reload', function (): void {
    TimeEntry::factory()->for($this->project)->create(['description' => 'Later work', 'worked_on' => '2026-03-20']);
    TimeEntry::factory()->for($this->project)->create(['description' => 'Earlier work', 'worked_on' => '2026-01-05']);

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project));

    expect($page->script(HIGHLIGHTED_TIME_ENTRIES))->toBe([]);

    $page->click('@project-log-time')
        ->fill('worked_on', '2026-02-10')
        ->fill('hours', '1')
        ->fill('description', 'Just logged')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertCount('@time-entry', 3);

    expect($page->script(TIME_ENTRY_DESCRIPTIONS))->toBe(['Later work', 'Just logged', 'Earlier work'])
        ->and($page->script(HIGHLIGHTED_TIME_ENTRIES))->toBe(['Just logged']);

    $page->refresh()->assertCount('@time-entry', 3);

    expect($page->script(HIGHLIGHTED_TIME_ENTRIES))->toBe([]);

    $page->assertNoJavascriptErrors();
});

it('shows HTML in a description and in the project name as plain text on the list and on the Log time page', function (): void {
    $name = '<img src=x onerror="window.hacked = 1"> O\'Brien & Sons';
    $description = '<img src=x onerror="window.hacked = 2"><script>window.hacked = 3</script> A & B';

    $this->project->update(['name' => $name]);
    TimeEntry::factory()->for($this->project)->create(['description' => $description]);

    $this->actingAs($this->user)
        ->get(route('project.show', $this->project))
        ->assertOk()
        ->assertDontSee('<img src=x onerror="window.hacked = 1">', false)
        ->assertDontSee('<img src=x onerror="window.hacked = 2">', false)
        ->assertDontSee('<script>window.hacked = 3</script>', false)
        ->assertSee('&lt;script&gt;window.hacked = 3&lt;/script&gt;', false);

    $this->get(route('time-entry.create', $this->project))
        ->assertOk()
        ->assertDontSee('<img src=x onerror="window.hacked = 1">', false)
        ->assertSee('&lt;img src=x onerror=', false);

    visit(route('project.show', $this->project))
        ->assertSeeIn('@time-entry-description', $description)
        ->assertSeeIn('main > div h1', $name)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    visit(route('time-entry.create', $this->project))
        ->assertSee('Add the time you spent on '.$name.'.')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

it('does not scroll sideways at 320 px on the project page with a very long word', function (): void {
    $description = str_repeat('a', 255);
    TimeEntry::factory()->nonBillable()->for($this->project)->create(['description' => $description, 'minutes' => 1439]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->resize(320, 800)
        ->assertSeeIn('@time-entry-description', $description)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertScript("document.querySelector('[data-test=\"time-entry-duration\"]').getBoundingClientRect().right <= window.innerWidth", true)
        ->assertNoJavascriptErrors();
});

it('does not scroll sideways at 320 px on the Log time page with a very long word', function (): void {
    $description = str_repeat('a', 255);

    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->resize(320, 800)
        ->fill('description', $description)
        ->press('@time-entry-submit')
        ->assertSeeIn('@error-hours', 'Please enter a duration.')
        ->assertValue('#description', $description)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavascriptErrors();
});

it('does not scroll sideways at 320 px on the Log time page with a very long project name', function (): void {
    $name = str_repeat('a', 255);
    $this->project->update(['name' => $name, 'slug' => 'long-name']);

    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->resize(320, 800)
        ->assertSee('Add the time you spent on '.$name.'.')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavascriptErrors();
});
