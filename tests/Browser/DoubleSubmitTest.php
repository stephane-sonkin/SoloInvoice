<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

/*
 * Notes, for every submit event, whether it was already cancelled, then cancels it so that nothing
 * leaves the page. Added once the page is loaded: it runs after the listener of single-submit.js.
 * Without the protection, two submits would give [false, false].
 */
const DOUBLE_SUBMIT_SPY = <<<'JS'
window.submits = [];
window.addEventListener('submit', (event) => {
    window.submits.push(event.defaultPrevented);
    event.preventDefault();
});
JS;

/*
 * Same notes, kept across the page change, and the form is really sent: the first send is only
 * held back for half a second, so that the page does not change in the middle of the double click.
 * `form.submit()` sends the form without a new submit event.
 */
const DOUBLE_SUBMIT_DELAYING_SPY = <<<'JS_WRAP'
window.addEventListener('submit', (event) => {
    const submits = JSON.parse(sessionStorage.getItem('submits') ?? '[]');
    submits.push(event.defaultPrevented);
    sessionStorage.setItem('submits', JSON.stringify(submits));

    if (! event.defaultPrevented) {
        event.preventDefault();
        setTimeout(() => HTMLFormElement.prototype.submit.call(event.target), 500);
    }
});
JS_WRAP;

/**
 * Open the form to protect, filled with valid data.
 */
function openFilledForm(string $form, TimeEntry $entry): mixed
{
    $project = $entry->project;

    return match ($form) {
        'log time' => visit(route('time-entry.create', $project))
            ->fill('hours', '1')
            ->fill('description', 'Only once'),
        'correct time' => visit(route('time-entry.edit', $entry))
            ->fill('description', 'Only once'),
        'delete time' => visit(route('time-entry.edit', $entry))
            ->click('@time-entry-delete')
            ->assertVisible('@modal-delete-time-entry'),
        'new client' => visit(route('client.index'))
            ->click('@client-new')
            ->fill('name', 'Only Once')
            ->fill('email', 'once@example.com'),
        'new project' => visit(route('project.index'))
            ->click('@project-new')
            ->select('client_id', (string) $project->client_id)
            ->fill('name', 'Only Once'),
    };
}

dataset('protected forms', [
    'log time' => ['log time', '[data-test="time-entry-submit"]'],
    'correct time' => ['correct time', '[data-test="time-entry-submit"]'],
    'delete time' => ['delete time', '[data-test="time-entry-delete-confirm"]'],
    'new client' => ['new client', '[data-test="client-submit"]'],
    'new project' => ['new project', '[data-test="project-submit"]'],
]);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
    $this->entry = TimeEntry::factory()->for($this->project)->create(['description' => 'Already there']);

    $this->actingAs($this->user);
});

it('cancels the second submit of a double click', function (string $form, string $button): void {
    $page = openFilledForm($form, $this->entry);
    $page->script(DOUBLE_SUBMIT_SPY);

    $page->page()->locator($button)->dblclick();

    $page->assertScript('JSON.stringify(window.submits)', '[false,true]')
        ->assertNoJavascriptErrors();
})->with('protected forms');

it('sends the form once on a real double click', function (string $form, string $button, string $message): void {
    $page = openFilledForm($form, $this->entry);
    $page->script(DOUBLE_SUBMIT_DELAYING_SPY);

    $page->page()->locator($button)->dblclick();

    $page->assertSee($message)
        ->assertScript("sessionStorage.getItem('submits')", '[false,true]')
        ->assertNoJavascriptErrors();

    // Entries, clients and projects after one single send (one of each exists before).
    expect([TimeEntry::count(), Client::count(), Project::count()])->toBe(match ($form) {
        'log time' => [2, 1, 1],
        'correct time' => [1, 1, 1],
        'delete time' => [0, 1, 1],
        'new client' => [1, 2, 1],
        'new project' => [1, 1, 2],
    });
})->with([
    'log time' => ['log time', '[data-test="time-entry-submit"]', 'Time logged!'],
    'correct time' => ['correct time', '[data-test="time-entry-submit"]', 'Time updated!'],
    'delete time' => ['delete time', '[data-test="time-entry-delete-confirm"]', 'Time deleted!'],
    'new client' => ['new client', '[data-test="client-submit"]', 'Client created!'],
    'new project' => ['new project', '[data-test="project-submit"]', 'Project created!'],
]);

it('cancels the second submit when the Enter key is pressed twice', function (string $form, string $field): void {
    $page = openFilledForm($form, $this->entry);
    $page->script(DOUBLE_SUBMIT_SPY);

    $page->keys($field, ['Enter', 'Enter'])
        ->assertScript('JSON.stringify(window.submits)', '[false,true]')
        ->assertNoJavascriptErrors();
})->with([
    'log time' => ['log time', '#hours'],
    'new client' => ['new client', '#name'],
    'new project' => ['new project', '#name'],
]);

it('marks the button with aria-disabled once the form is being sent, without disabling it', function (): void {
    $page = openFilledForm('log time', $this->entry);
    $page->script(DOUBLE_SUBMIT_SPY);

    $page->assertAttributeMissing('@time-entry-submit', 'aria-disabled')
        ->click('@time-entry-submit')
        ->assertAttribute('@time-entry-submit', 'aria-disabled', 'true')
        ->assertScript("document.querySelector('[data-test=\"time-entry-submit\"]').disabled", false)
        ->assertNoJavascriptErrors();
});

it('does not lock a form that the browser refuses to send, which can then be sent', function (): void {
    $page = visit(route('time-entry.create', $this->project))
        ->fill('hours', '1')
        ->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign/time/create')
        ->assertScript("document.getElementById('description').validity.valueMissing", true)
        ->assertScript("document.querySelector('[data-test=\"time-entry-form\"]').hasAttribute('data-submitting')", false)
        ->assertAttributeMissing('@time-entry-submit', 'aria-disabled');

    $page->fill('description', 'Sent after all')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::where('description', 'Sent after all')->count())->toBe(1);
});

it('does not lock a form whose submit another script has cancelled', function (): void {
    $page = openFilledForm('log time', $this->entry);
    $page->script("document.querySelector('[data-test=\"time-entry-form\"]').addEventListener('submit', (event) => event.preventDefault())");

    $page->click('@time-entry-submit')
        ->assertScript("document.querySelector('[data-test=\"time-entry-form\"]').hasAttribute('data-submitting')", false)
        ->assertAttributeMissing('@time-entry-submit', 'aria-disabled')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1);
});

it('lets the form be sent again after an error from the server', function (): void {
    visit(route('time-entry.create', $this->project))
        ->fill('description', 'Second try')
        ->press('@time-entry-submit')
        ->assertSeeIn('@error-hours', 'Please enter a duration.')
        ->assertAttributeMissing('@time-entry-submit', 'aria-disabled')
        ->fill('hours', '1')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::where('description', 'Second try')->count())->toBe(1);
});

it('unlocks the form when the browser restores the page with "Back"', function (): void {
    $locked = "document.querySelector('[data-test=\"time-entry-form\"]').hasAttribute('data-submitting')";

    $page = openFilledForm('log time', $this->entry);
    $page->script(DOUBLE_SUBMIT_SPY);

    $page->click('@time-entry-submit')
        ->assertScript($locked, true);

    // A first display is not a restored page: the form stays locked.
    $page->script("window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: false }))");
    $page->assertScript($locked, true);

    $page->script("window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true }))");
    $page->assertScript($locked, false)
        ->assertAttributeMissing('@time-entry-submit', 'aria-disabled')
        ->click('@time-entry-submit')
        ->assertScript('JSON.stringify(window.submits)', '[false,false]')
        ->assertNoJavascriptErrors();
});
