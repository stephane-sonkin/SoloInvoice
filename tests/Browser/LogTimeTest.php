<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\Date;

// Turns off the browser checks (required, min, max, maxlength) so the form reaches the server.
const LOG_TIME_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="time-entry-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

/**
 * The data of a valid time entry, as the form sends it, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function validTimeData(array $changes = []): array
{
    return [
        'worked_on' => '2026-01-15',
        'hours' => '1',
        'minutes' => '30',
        'description' => 'Designed the home page.',
        'billable' => '1',
        ...$changes,
    ];
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
});

it('logs time with the real form, from the project page, and shows the line and the total', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-log-time')
        ->assertPathIs('/projects/website-redesign/time/create')
        ->fill('worked_on', '2026-01-15')
        ->fill('hours', '1')
        ->fill('minutes', '30')
        ->fill('description', 'Designed the home page.')
        ->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign')
        ->assertSeeIn('@flash-success', 'Time logged!')
        ->assertCount('@time-entry', 1)
        ->assertSeeIn('@time-entry-description', 'Designed the home page.')
        ->assertSeeIn('@time-entry-date', 'Jan 15, 2026')
        ->assertSeeIn('@time-entry-duration', '1 h 30 min')
        ->assertSeeIn('@project-time-total', '1 h 30 min')
        ->assertMissing('@time-entry-non-billable')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1);

    $entry = TimeEntry::firstOrFail();

    expect($entry->worked_on->toDateString())->toBe('2026-01-15')
        ->and($entry)
        ->minutes->toBe(90)
        ->description->toBe('Designed the home page.')
        ->billable->toBeTrue()
        ->project_id->toBe($this->project->id)
        ->user_id->toBe($this->user->id);
});

/*
 * 21:00 in Moncton in June is already the next day in UTC: "today" must stay the local date.
 * The frozen date stays far after the real one, so the session cookie never expires in the browser.
 */
it('proposes the local date and a ticked billable box, even in the evening when it is already tomorrow in UTC', function (): void {
    $this->travelTo(Date::parse('2099-06-15 21:00', 'America/Moncton'));

    expect(now()->utc()->toDateString())->toBe('2099-06-16');

    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->assertValue('#worked_on', '2099-06-15')
        ->assertAttribute('#worked_on', 'max', '2099-06-15')
        ->assertValue('#hours', '')
        ->assertValue('#minutes', '')
        ->assertValue('#description', '')
        ->assertChecked('billable')
        ->fill('hours', '2')
        ->fill('description', 'Evening work.')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertSeeIn('@time-entry-date', 'Jun 15, 2099')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::firstOrFail()->worked_on->toDateString())->toBe('2099-06-15');
});

it('refuses tomorrow in the evening, although it is already tomorrow in UTC', function (): void {
    $this->travelTo(Date::parse('2099-06-15 21:00', 'America/Moncton'));

    $this->actingAs($this->user)
        ->from(route('time-entry.create', $this->project))
        ->post(route('time-entry.store', $this->project), validTimeData(['worked_on' => '2099-06-16']))
        ->assertRedirect(route('time-entry.create', $this->project))
        ->assertSessionHasErrors(['worked_on' => 'The date cannot be in the future.']);

    expect(TimeEntry::count())->toBe(0);
});

it('stores the duration in minutes', function (string $hours, string $minutes, int $expected): void {
    $this->actingAs($this->user)
        ->post(route('time-entry.store', $this->project), validTimeData(['hours' => $hours, 'minutes' => $minutes]))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Time logged!');

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::firstOrFail()->minutes)->toBe($expected);
})->with([
    '1 h 30' => ['1', '30', 90],
    'hours only' => ['2', '', 120],
    'minutes only' => ['', '45', 45],
    '24 h 0' => ['24', '0', 1440],
    '0 h 1' => ['0', '1', 1],
    '23 h 59' => ['23', '59', 1439],
]);

it('accepts numbers typed with a leading zero in the real form', function (string $hours, string $minutes, int $expected): void {
    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->fill('hours', $hours)
        ->fill('minutes', $minutes)
        ->fill('description', 'Leading zero.')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::firstOrFail()->minutes)->toBe($expected);
})->with([
    '1 h 05' => ['1', '05', 65],
    '2 h 00' => ['2', '00', 120],
    '08 h and no minutes' => ['08', '', 480],
]);

// The browser counts the line break as 1 character but sends it as 2.
it('saves a description of 255 characters with a line break and shows the break in the list', function (): void {
    $description = str_repeat('a', 200)."\n".str_repeat('b', 54);

    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->fill('hours', '1')
        ->fill('description', $description)
        ->assertScript("document.getElementById('description').value.length === 255")
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertScript("document.querySelector('[data-test=\"time-entry-description\"]').innerText.trim() === '".str_repeat('a', 200).'\\n'.str_repeat('b', 54)."'")
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::firstOrFail()->description)->toBe($description);
});

it('accepts a description of exactly 255 characters', function (): void {
    $description = str_repeat('a', 255);

    $this->actingAs($this->user)
        ->post(route('time-entry.store', $this->project), validTimeData(['description' => $description]))
        ->assertSessionHasNoErrors();

    expect(TimeEntry::firstOrFail()->description)->toBe($description);
});

it('logs non-billable time when the box is unticked, and shows the badge', function (): void {
    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->fill('hours', '1')
        ->fill('description', 'Internal meeting.')
        ->uncheck('billable')
        ->press('@time-entry-submit')
        ->assertSee('Time logged!')
        ->assertSeeIn('@time-entry-non-billable', 'Non-billable')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::firstOrFail()->billable)->toBeFalse();
});

it('treats a billable box that is not sent as non-billable', function (): void {
    $data = validTimeData();
    unset($data['billable']);

    $this->actingAs($this->user)
        ->post(route('time-entry.store', $this->project), $data)
        ->assertSessionHasNoErrors();

    expect(TimeEntry::firstOrFail()->billable)->toBeFalse();
});

it('shows the duration error on the page and keeps the typed values and the state of the box', function (bool $billable): void {
    $this->actingAs($this->user);

    $page = visit(route('time-entry.create', $this->project))
        ->fill('worked_on', '2026-01-15')
        ->fill('description', 'Kept description.');

    if (! $billable) {
        $page->uncheck('billable');
    }

    $page->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign/time/create')
        ->assertSeeIn('@error-hours', 'Please enter a duration.')
        ->assertValue('#worked_on', '2026-01-15')
        ->assertValue('#description', 'Kept description.')
        ->assertMissing('@flash-success')
        ->assertNoJavascriptErrors();

    $billable ? $page->assertChecked('billable') : $page->assertNotChecked('billable');

    expect(TimeEntry::count())->toBe(0);
})->with([
    'box ticked' => [true],
    'box unticked' => [false],
]);

it('shows the server error for values typed in the form, keeps them and saves nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user);

    $values = validTimeData($changes);
    unset($values['billable']);

    $page = visit(route('time-entry.create', $this->project));
    $page->script(LOG_TIME_NO_VALIDATE);

    foreach ($values as $name => $value) {
        $page->fill($name, $value);
    }

    $page->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign/time/create')
        ->assertSeeIn('@error-'.$field, $message)
        ->assertNoJavascriptErrors();

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    $page->assertChecked('billable');

    expect(TimeEntry::count())->toBe(0);
})->with('invalid time data typed in the form');

it('saves nothing when the form is cancelled', function (): void {
    $this->actingAs($this->user);

    visit(route('time-entry.create', $this->project))
        ->fill('hours', '3')
        ->fill('description', 'Never saved.')
        ->click('@time-entry-cancel')
        ->assertPathIs('/projects/website-redesign')
        ->assertSee('No time logged yet')
        ->assertDontSee('Never saved.')
        ->assertMissing('@flash-success')
        ->assertNoJavascriptErrors();

    expect(TimeEntry::count())->toBe(0);
});

it('refuses invalid data sent straight to the server and saves nothing', function (array $changes, string $field, string $message): void {
    $url = route('time-entry.create', $this->project);

    $this->actingAs($this->user)
        ->from($url)
        ->post(route('time-entry.store', $this->project), validTimeData($changes))
        ->assertRedirect($url)
        ->assertSessionHasErrors([$field => $message])
        ->assertSessionMissing('success');

    expect(TimeEntry::count())->toBe(0);
})->with('invalid time data');

// Followed redirect: the form is displayed again, with the message under the right field.
it('shows the error again on the form after data is refused by the server', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user)
        ->from(route('time-entry.create', $this->project))
        ->followingRedirects()
        ->post(route('time-entry.store', $this->project), validTimeData($changes))
        ->assertOk()
        ->assertSeeInOrder(['data-test="error-'.$field.'"', $message], false)
        ->assertDontSee('Time logged!');

    expect(TimeEntry::count())->toBe(0);
})->with('invalid time data');

it('reports every required field when nothing is sent', function (): void {
    $this->actingAs($this->user)
        ->post(route('time-entry.store', $this->project), [])
        ->assertSessionHasErrors([
            'worked_on' => 'Please choose a date.',
            'hours' => 'Please enter a duration.',
            'description' => 'The description field is required.',
        ]);

    expect(TimeEntry::count())->toBe(0);
});

it('logs the time on the project of the address for the logged in user, whatever ids and total are sent', function (): void {
    $other = User::factory()->create();
    $foreignProject = Project::factory()->for($other)->create();
    $secondProject = Project::factory()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user)
        ->post(route('time-entry.store', $this->project), [
            ...validTimeData(),
            'user_id' => $other->id,
            'project_id' => $foreignProject->id,
            'total_minutes' => 9999,
            'id' => 4242,
        ])
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHasNoErrors();

    expect(TimeEntry::count())->toBe(1)
        ->and(TimeEntry::firstOrFail())
        ->id->not->toBe(4242)
        ->user_id->toBe($this->user->id)
        ->project_id->toBe($this->project->id)
        ->minutes->toBe(90)
        ->and($foreignProject->timeEntries()->count())->toBe(0)
        ->and($secondProject->timeEntries()->count())->toBe(0)
        ->and($other->timeEntries()->count())->toBe(0);
});
