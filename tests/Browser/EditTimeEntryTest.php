<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;

// Turns off the browser checks (required, min, max, maxlength) so the form reaches the server.
const EDIT_TIME_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="time-entry-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

const EDIT_TIME_HIGHLIGHTED = "Array.from(document.querySelectorAll('[data-test=\"time-entry\"].row-new [data-test=\"time-entry-description\"]')).map((line) => line.textContent.trim())";

/**
 * A valid correction, different from the stored entry, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function correctedTimeData(array $changes = []): array
{
    return [
        'worked_on' => '2026-02-20',
        'hours' => '3',
        'minutes' => '15',
        'description' => 'Corrected work.',
        'billable' => '1',
        ...$changes,
    ];
}

/**
 * The "Edit" link of the line that shows this description.
 */
function editTimeLinkOf(string $description): string
{
    return '[data-test="time-entry"]:has-text("'.$description.'") [data-test="time-entry-edit"]';
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website Redesign']);
    $this->entry = TimeEntry::factory()->for($this->project)->create([
        'worked_on' => '2026-01-15',
        'minutes' => 90,
        'description' => 'Designed the home page.',
        'created_at' => '2026-01-16 12:00:00',
        'updated_at' => '2026-01-16 12:00:00',
    ]);
    $this->before = $this->entry->fresh()->getAttributes();
});

it('opens the form of the clicked line, filled with its values', function (): void {
    TimeEntry::factory()->nonBillable()->for($this->project)->create(['description' => 'Another line', 'worked_on' => '2026-03-01', 'minutes' => 600]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click(editTimeLinkOf('Designed the home page.'))
        ->assertPathIs('/time-entries/'.$this->entry->id.'/edit')
        ->assertSee('Edit time')
        ->assertSee('Correct the time you spent on Website Redesign.')
        ->assertValue('#worked_on', '2026-01-15')
        ->assertValue('#hours', '1')
        ->assertValue('#minutes', '30')
        ->assertValue('#description', 'Designed the home page.')
        ->assertChecked('billable')
        ->assertSeeIn('@time-entry-submit', 'Save changes')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->getAttributes())->toBe($this->before);
});

it('splits the stored minutes into hours and minutes and shows the stored billable box', function (int $minutes, string $hoursShown, string $minutesShown, bool $billable): void {
    $this->entry->update(['minutes' => $minutes, 'billable' => $billable]);

    $this->actingAs($this->user);

    $page = visit(route('time-entry.edit', $this->entry))
        ->assertValue('#hours', $hoursShown)
        ->assertValue('#minutes', $minutesShown)
        ->assertNoJavascriptErrors();

    $billable ? $page->assertChecked('billable') : $page->assertNotChecked('billable');
})->with([
    '24 h' => [1440, '24', '0', true],
    '45 min' => [45, '0', '45', true],
    '2 h, not billable' => [120, '2', '0', false],
    '1 min' => [1, '0', '1', true],
]);

it('corrects the time with the real form, highlights the line and recalculates the total', function (): void {
    $kept = TimeEntry::factory()->for($this->project)->create(['description' => 'Kept as it is', 'worked_on' => '2026-01-10', 'minutes' => 60]);
    $sameUserProject = Project::factory()->for($this->user)->for($this->client)->create();
    $elsewhere = TimeEntry::factory()->for($sameUserProject)->create();
    $foreign = TimeEntry::factory()->create();

    $untouched = fn (): array => [
        $kept->fresh()->getAttributes(),
        $elsewhere->fresh()->getAttributes(),
        $foreign->fresh()->getAttributes(),
    ];
    $untouchedBefore = $untouched();

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project))
        ->assertSeeIn('@project-time-total', '2 h 30 min')
        ->click(editTimeLinkOf('Designed the home page.'))
        ->fill('worked_on', '2026-02-20')
        ->fill('hours', '3')
        ->fill('minutes', '15')
        ->fill('description', 'Corrected work.')
        ->uncheck('billable')
        ->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign')
        ->assertSeeIn('@flash-success', 'Time updated!')
        ->assertCount('@time-entry', 2)
        ->assertSee('Corrected work.')
        ->assertDontSee('Designed the home page.')
        ->assertSeeIn('@project-time-total', '4 h 15 min')
        ->assertCount('@time-entry-non-billable', 1)
        ->assertNoJavascriptErrors();

    expect($page->script(EDIT_TIME_HIGHLIGHTED))->toBe(['Corrected work.']);

    $entry = $this->entry->fresh();

    expect($entry->worked_on->toDateString())->toBe('2026-02-20')
        ->and($entry)
        ->minutes->toBe(195)
        ->description->toBe('Corrected work.')
        ->billable->toBeFalse()
        ->project_id->toBe($this->project->id)
        ->user_id->toBe($this->user->id)
        ->and($entry->getAttributes()['created_at'])->toBe($this->before['created_at'])
        ->and($untouched())->toBe($untouchedBefore)
        ->and(TimeEntry::count())->toBe(4);
});

it('makes a non-billable entry billable again when the box is ticked', function (): void {
    $this->entry->update(['billable' => false]);

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->check('billable')
        ->press('@time-entry-submit')
        ->assertSee('Time updated!')
        ->assertMissing('@time-entry-non-billable')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->billable)->toBeTrue();
});

it('changes nothing when the form is saved without touching anything', function (array $attributes): void {
    $this->entry->forceFill([...$attributes, 'updated_at' => '2026-01-16 12:00:00'])->saveQuietly();
    $before = $this->entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->press('@time-entry-submit')
        ->assertPathIs('/projects/website-redesign')
        ->assertSee('Time updated!')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->getAttributes())->toBe($before)
        ->and(TimeEntry::count())->toBe(1);
})->with([
    'billable, 1 h 30' => [['minutes' => 90]],
    'not billable, 45 min' => [['minutes' => 45, 'billable' => false]],
    '24 h' => [['minutes' => 1440]],
    '255 characters with a line break' => [['description' => str_repeat('a', 200)."\n".str_repeat('b', 54)]],
]);

it('saves a corrected description of 255 characters with a line break', function (): void {
    $description = str_repeat('c', 100)."\n".str_repeat('d', 154);

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->fill('description', $description)
        ->assertScript("document.getElementById('description').value.length === 255")
        ->press('@time-entry-submit')
        ->assertSee('Time updated!')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->description)->toBe($description);
});

it('changes nothing when the correction is left without saving', function (string $exit): void {
    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->fill('hours', '5')
        ->fill('description', 'Never saved.')
        ->uncheck('billable')
        ->click($exit)
        ->assertPathIs('/projects/website-redesign')
        ->assertSeeIn('@time-entry-description', 'Designed the home page.')
        ->assertSeeIn('@time-entry-duration', '1 h 30 min')
        ->assertDontSee('Never saved.')
        ->assertMissing('@flash-success')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->getAttributes())->toBe($this->before);
})->with([
    'Cancel' => ['@time-entry-cancel'],
    'Back to project' => ['@time-entry-back'],
]);

it('stores the corrected duration in minutes', function (string $hours, string $minutes, int $expected): void {
    $this->actingAs($this->user)
        ->patch(route('time-entry.update', $this->entry), correctedTimeData(['hours' => $hours, 'minutes' => $minutes]))
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Time updated!');

    expect($this->entry->fresh()->minutes)->toBe($expected)
        ->and(TimeEntry::count())->toBe(1);
})->with([
    'hours only' => ['2', '', 120],
    'minutes only' => ['', '45', 45],
    '24 h 0' => ['24', '0', 1440],
    'leading zeros' => ['01', '05', 65],
]);

it('treats a billable box that is not sent as non-billable', function (): void {
    $data = correctedTimeData();
    unset($data['billable']);

    $this->actingAs($this->user)
        ->patch(route('time-entry.update', $this->entry), $data)
        ->assertSessionHasNoErrors();

    expect($this->entry->fresh()->billable)->toBeFalse();
});

it('refuses invalid data sent straight to the server and changes nothing', function (array $changes, string $field, string $message): void {
    $url = route('time-entry.edit', $this->entry);

    $this->actingAs($this->user)
        ->from($url)
        ->patch(route('time-entry.update', $this->entry), correctedTimeData($changes))
        ->assertRedirect($url)
        ->assertSessionHasErrors([$field => $message])
        ->assertSessionMissing('success');

    expect($this->entry->fresh()->getAttributes())->toBe($this->before)
        ->and(TimeEntry::count())->toBe(1);
})->with('invalid time data');

// Followed redirect: the edit form is displayed again, with the message under the right field.
it('shows the error again on the edit form after data is refused by the server', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user)
        ->from(route('time-entry.edit', $this->entry))
        ->followingRedirects()
        ->patch(route('time-entry.update', $this->entry), correctedTimeData($changes))
        ->assertOk()
        ->assertSee('Edit time')
        ->assertSeeInOrder(['data-test="error-'.$field.'"', $message], false)
        ->assertDontSee('Time updated!');

    expect($this->entry->fresh()->getAttributes())->toBe($this->before);
})->with('invalid time data');

it('reports every required field when nothing is sent and changes nothing', function (): void {
    $this->actingAs($this->user)
        ->patch(route('time-entry.update', $this->entry), [])
        ->assertSessionHasErrors([
            'worked_on' => 'Please choose a date.',
            'hours' => 'Please enter a duration.',
            'description' => 'The description field is required.',
        ]);

    expect($this->entry->fresh()->getAttributes())->toBe($this->before);
});

it('shows the server error on the edit form, keeps the typed values and the unticked box, and changes nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user);

    $values = correctedTimeData($changes);
    unset($values['billable']);

    $page = visit(route('time-entry.edit', $this->entry));
    $page->script(EDIT_TIME_NO_VALIDATE);

    foreach ($values as $name => $value) {
        $page->fill($name, $value);
    }

    $page->uncheck('billable')
        ->press('@time-entry-submit')
        ->assertPathIs('/time-entries/'.$this->entry->id.'/edit')
        ->assertSeeIn('@error-'.$field, $message)
        ->assertNotChecked('billable')
        ->assertMissing('@flash-success')
        ->assertMissing('@modal-delete-time-entry')
        ->assertNoJavascriptErrors();

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    expect($this->entry->fresh()->getAttributes())->toBe($this->before);
})->with('invalid time data typed in the form');

it('keeps the box that was ticked after an error on a non-billable entry', function (): void {
    $this->entry->update(['billable' => false]);
    $before = $this->entry->fresh()->getAttributes();

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->fill('hours', '0')
        ->fill('minutes', '0')
        ->check('billable')
        ->press('@time-entry-submit')
        ->assertSeeIn('@error-hours', 'Please enter a duration.')
        ->assertChecked('billable')
        ->assertNoJavascriptErrors();

    expect($this->entry->fresh()->getAttributes())->toBe($before);
});

it('keeps the project and the user of the entry, whatever ids are sent', function (): void {
    $other = User::factory()->create();
    $foreignProject = Project::factory()->for($other)->create();
    $secondProject = Project::factory()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user)
        ->patch(route('time-entry.update', $this->entry), [
            ...correctedTimeData(),
            'user_id' => $other->id,
            'project_id' => $foreignProject->id,
            'id' => 4242,
            'total_minutes' => 9999,
        ])
        ->assertRedirect(route('project.show', $this->project))
        ->assertSessionHasNoErrors();

    expect($this->entry->fresh())
        ->user_id->toBe($this->user->id)
        ->project_id->toBe($this->project->id)
        ->minutes->toBe(195)
        ->and(TimeEntry::find(4242))->toBeNull()
        ->and(TimeEntry::count())->toBe(1)
        ->and($secondProject->timeEntries()->count())->toBe(0)
        ->and($foreignProject->timeEntries()->count())->toBe(0);
});

it('shows HTML in the description and in the project name as plain text on the edit form', function (): void {
    $description = '</textarea><script>window.hacked = 1</script><img src=x onerror="window.hacked = 2">';
    $name = '<img src=x onerror="window.hacked = 3"> O\'Brien & Sons';

    $this->project->update(['name' => $name]);
    $this->entry->update(['description' => $description]);

    $this->actingAs($this->user)
        ->get(route('time-entry.edit', $this->entry))
        ->assertOk()
        ->assertDontSee('</textarea><script>', false)
        ->assertDontSee('<img src=x onerror="window.hacked = 2">', false)
        ->assertDontSee('<img src=x onerror="window.hacked = 3">', false)
        ->assertSee('&lt;/textarea&gt;&lt;script&gt;', false);

    visit(route('time-entry.edit', $this->entry))
        ->assertValue('#description', $description)
        ->assertSee('Correct the time you spent on '.$name.'.')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

it('does not scroll sideways at 320 px on the Edit time page, with or without the confirmation', function (): void {
    $name = str_repeat('a', 255);
    $description = str_repeat('b', 255);

    $this->project->update(['name' => $name, 'slug' => 'long-name']);
    $this->entry->update(['description' => $description, 'minutes' => 1439]);

    $this->actingAs($this->user);

    visit(route('time-entry.edit', $this->entry))
        ->resize(320, 800)
        ->assertValue('#description', $description)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->click('@time-entry-delete')
        ->assertVisible('@modal-delete-time-entry')
        ->assertScript("document.querySelector('[data-test=\"time-entry-delete-confirm\"]').getBoundingClientRect().right <= window.innerWidth", true)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavascriptErrors();
});

it('does not scroll sideways at 320 px on the project page with its Edit links', function (): void {
    $this->entry->update(['description' => str_repeat('a', 255), 'minutes' => 1439, 'billable' => false]);
    TimeEntry::factory()->for($this->project)->create(['description' => 'Short', 'minutes' => 1]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->resize(320, 800)
        ->assertCount('@time-entry-edit', 2)
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertScript("Array.from(document.querySelectorAll('[data-test=\"time-entry-edit\"]')).every((link) => { const box = link.getBoundingClientRect(); return box.width > 0 && box.left >= 0 && box.right <= window.innerWidth; })", true)
        ->assertNoJavascriptErrors();
});
