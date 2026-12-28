<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\ProjectStatus;

// Turns off the browser checks (required, min, max, maxlength) so the form reaches the server.
const EDIT_PROJECT_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="project-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

/**
 * The data of a valid change of a project, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function editProjectData(Client $client, array $changes = []): array
{
    return [
        'client_id' => (string) $client->id,
        'name' => 'New Name',
        'description' => 'New description.',
        'hourly_rate' => '99.99',
        ...$changes,
    ];
}

beforeEach(function (): void {
    $this->user = User::factory()->create();

    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
    $this->otherClient = Client::factory()->for($this->user)->create(['name' => 'Globex']);

    $this->project = Project::factory()->for($this->user)->for($this->client)->create([
        'name' => 'Old Name',
        'description' => 'Old description.',
        'hourly_rate' => 8550,
    ]);
});

it('opens the edit form filled with the current details of the project, the rate in dollars', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->assertMissing('@modal-edit-project')
        ->click('@project-edit')
        ->assertVisible('@modal-edit-project')
        ->assertSeeIn('@modal-edit-project', 'Edit project')
        ->assertSeeIn('@project-submit', 'Save changes')
        ->assertValue('#client_id', (string) $this->client->id)
        ->assertValue('#name', 'Old Name')
        ->assertValue('#description', 'Old description.')
        ->assertValue('#hourly_rate', '85.50')
        ->assertNoJavascriptErrors();
});

it('leaves the rate and the description empty in the form when the project has none', function (): void {
    $this->user->update(['default_hourly_rate' => 6000]);
    $this->project->update(['hourly_rate' => null, 'description' => null]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->assertValue('#hourly_rate', '')
        ->assertValue('#description', '')
        ->assertNoJavascriptErrors();
});

it('keeps the stored rate when the form is saved without touching it', function (?int $cents, string $shown): void {
    $this->project->update(['hourly_rate' => $cents]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->assertValue('#hourly_rate', $shown)
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->hourly_rate)->toBe($cents);
})->with([
    'no rate' => [null, ''],
    'a rate of 0' => [0, '0.00'],
    'a rate with cents' => [1999, '19.99'],
    'a rate above 1000 dollars' => [1000000, '10000.00'],
]);

it('updates the client, the name, the description and the rate with the real form', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->select('client_id', (string) $this->otherClient->id)
        ->fill('name', 'New Name')
        ->fill('description', 'New description.')
        ->fill('hourly_rate', '99.99')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertPathIs('/projects/new-name')
        ->assertSeeIn('main > div h1', 'New Name')
        ->assertSeeIn('@project-client', 'Globex')
        ->assertSeeIn('@project-rate', '$99.99 /h')
        ->assertSeeIn('@project-description', 'New description.')
        ->assertMissing('@modal-edit-project')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh())
        ->user_id->toBe($this->user->id)
        ->client_id->toBe($this->otherClient->id)
        ->name->toBe('New Name')
        ->slug->toBe('new-name')
        ->description->toBe('New description.')
        ->hourly_rate->toBe(9999)
        ->status->toBe(ProjectStatus::Active)
        ->and(Project::count())->toBe(1);
});

it('moves the project to the new address when the name changes and gives a 404 at the old one', function (): void {
    $this->actingAs($this->user)
        ->patch('/projects/old-name', editProjectData($this->client))
        ->assertRedirect(url('/projects/new-name'))
        ->assertSessionHas('success', 'Project updated!')
        ->assertSessionHasNoErrors();

    expect($this->project->fresh()->slug)->toBe('new-name');

    $this->get('/projects/old-name')->assertNotFound();

    visit('/projects/old-name')->assertSee('Page not found');
    visit('/projects/new-name')->assertSeeIn('main > div h1', 'New Name')->assertNoJavascriptErrors();
});

it('keeps the address when the name does not change', function (): void {
    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), editProjectData($this->otherClient, ['name' => 'Old Name']))
        ->assertRedirect(url('/projects/old-name'))
        ->assertSessionHasNoErrors();

    expect($this->project->fresh())
        ->slug->toBe('old-name')
        ->client_id->toBe($this->otherClient->id)
        ->description->toBe('New description.');
});

it('keeps a numbered address when the name does not change, even once the plain address is free', function (bool $plainAddressStillTaken): void {
    $first = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website']);
    $second = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Website', 'slug' => 'website-2']);

    if (! $plainAddressStillTaken) {
        $first->delete();
    }

    $this->actingAs($this->user);

    visit('/projects/website-2')
        ->click('@project-edit')
        ->fill('description', 'Changed, same name.')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertPathIs('/projects/website-2')
        ->assertSeeIn('@project-description', 'Changed, same name.')
        ->assertNoJavascriptErrors();

    expect($second->fresh()->slug)->toBe('website-2');
})->with([
    'plain address still taken' => [true],
    'plain address now free' => [false],
]);

it('numbers the address when the new name is already used by another project of the user', function (): void {
    $taken = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'New Name']);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('name', 'New Name')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertPathIs('/projects/new-name-2')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->slug)->toBe('new-name-2')
        ->and($taken->fresh()->slug)->toBe('new-name');
});

it('does not number the address for a project of another user with the same name', function (): void {
    $foreign = Project::factory()->create(['name' => 'New Name']);

    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), editProjectData($this->client))
        ->assertRedirect(url('/projects/new-name'));

    expect($this->project->fresh()->slug)->toBe('new-name')
        ->and($foreign->fresh()->slug)->toBe('new-name');
});

it('does not number the address when the new name only differs from the old one by its punctuation', function (): void {
    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), editProjectData($this->client, ['name' => 'Old name!']))
        ->assertRedirect(url('/projects/old-name'));

    expect($this->project->fresh())
        ->name->toBe('Old name!')
        ->slug->toBe('old-name');
});

it('stores null when the rate is emptied and shows the default rate', function (): void {
    $this->user->update(['default_hourly_rate' => 6000]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('hourly_rate', '')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertSeeIn('@project-rate', '$60.00 /h')
        ->assertSeeIn('@project-rate', '(default rate)')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->hourly_rate)->toBeNull();
});

it('keeps a rate of 0 as 0 and does not replace it with the default rate', function (): void {
    $this->user->update(['default_hourly_rate' => 6000]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('hourly_rate', '0')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertSeeIn('@project-rate', '$0.00 /h')
        ->assertDontSee('(default rate)')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->hourly_rate)->toBe(0);
});

it('stores the new rate in cents, rounded correctly', function (string $typed, int $expectedCents): void {
    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), editProjectData($this->client, ['hourly_rate' => $typed]))
        ->assertSessionHasNoErrors();

    expect($this->project->fresh()->hourly_rate)->toBe($expectedCents);
})->with([
    '19.99' => ['19.99', 1999],
    '0.29' => ['0.29', 29],
    '0.01' => ['0.01', 1],
    '75.5' => ['75.5', 7550],
    '75' => ['75', 7500],
    'the maximum 10000' => ['10000', 1000000],
]);

it('stores null when the description is emptied', function (): void {
    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('description', '')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertMissing('@project-description')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh())
        ->description->toBeNull()
        ->name->toBe('Old Name');
});

it('accepts a name and a description of exactly the maximum length', function (): void {
    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), editProjectData($this->client, [
            'name' => str_repeat('a', 255),
            'description' => str_repeat('b', 2000),
        ]))
        ->assertSessionHasNoErrors();

    expect($this->project->fresh())
        ->name->toBe(str_repeat('a', 255))
        ->description->toBe(str_repeat('b', 2000));
});

it('changes nothing when the edit form is cancelled', function (): void {
    $before = $this->project->fresh()->getAttributes();

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->select('client_id', (string) $this->otherClient->id)
        ->fill('name', 'Typed but cancelled')
        ->fill('description', 'Never saved.')
        ->fill('hourly_rate', '1')
        ->click('@project-cancel')
        ->assertMissing('@modal-edit-project')
        ->assertPathIs('/projects/old-name')
        ->assertSeeIn('main > div h1', 'Old Name')
        ->assertDontSee('Project updated!')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->getAttributes())->toBe($before);
});

it('refuses invalid data typed in the edit form, shows the error, keeps the typed values and changes nothing', function (array $changes, string $field, string $message): void {
    $before = $this->project->fresh()->getAttributes();

    $this->actingAs($this->user);

    $values = editProjectData($this->otherClient, $changes);

    $page = visit(route('project.show', $this->project));
    $page->script(EDIT_PROJECT_NO_VALIDATE);
    $page->click('@project-edit');

    foreach ($values as $name => $value) {
        if ($name === 'client_id') {
            $page->select('client_id', $value);

            continue;
        }

        $page->fill($name, $value);
    }

    $page->press('@project-submit')
        ->assertPathIs('/projects/old-name')
        ->assertSeeIn('@error-'.$field, $message)
        ->assertVisible('@modal-edit-project')
        ->assertMissing('@modal-delete-project')
        ->assertDontSee('Project updated!')
        ->assertNoJavascriptErrors();

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    expect($this->project->fresh()->getAttributes())->toBe($before);
})->with('invalid project data typed in the form');

/**
 * The browser blocks some of these values itself (required, min, max, number field),
 * so the request is sent directly to make sure the server refuses them too.
 */
it('rejects an invalid change sent straight to the server and changes nothing', function (array $changes, string $field, string $message): void {
    $before = $this->project->fresh()->getAttributes();
    $showUrl = route('project.show', $this->project);

    $this->actingAs($this->user)
        ->from($showUrl)
        ->patch(route('project.update', $this->project), editProjectData($this->otherClient, $changes))
        ->assertRedirect($showUrl)
        ->assertSessionHasErrors([$field => $message])
        ->assertSessionMissing('success');

    expect($this->project->fresh()->getAttributes())->toBe($before);
})->with('invalid project data');

it('rejects the client of another user and changes nothing', function (): void {
    $foreignClient = Client::factory()->create(['name' => 'Foreign Client']);
    $before = $this->project->fresh()->getAttributes();
    $showUrl = route('project.show', $this->project);

    $this->actingAs($this->user)
        ->from($showUrl)
        ->patch(route('project.update', $this->project), editProjectData($foreignClient))
        ->assertRedirect($showUrl)
        ->assertSessionHasErrors(['client_id' => 'Please choose a valid client.']);

    expect($this->project->fresh()->getAttributes())->toBe($before)
        ->and($foreignClient->projects()->count())->toBe(0);
});

it('does not offer the client of another user and refuses it when forced into the list', function (): void {
    $foreignClient = Client::factory()->create(['name' => 'Foreign Client']);
    $before = $this->project->fresh()->getAttributes();

    $this->actingAs($this->user);

    $page = visit(route('project.show', $this->project));

    $options = $page->script("Array.from(document.querySelectorAll('#client_id option')).map((option) => option.textContent.trim())");

    expect($options)->toBe(['Choose a client', 'Acme Corp', 'Globex']);

    $page->script(<<<JS
const select = document.getElementById('client_id');
const option = document.createElement('option');
option.value = '{$foreignClient->id}';
option.textContent = 'Forged option';
select.appendChild(option);
JS);

    $page->click('@project-edit')
        ->select('client_id', (string) $foreignClient->id)
        ->press('@project-submit')
        ->assertPathIs('/projects/old-name')
        ->assertSeeIn('@error-client_id', 'Please choose a valid client.')
        ->assertVisible('@modal-edit-project')
        ->assertDontSee('Foreign Client')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh()->getAttributes())->toBe($before);
});

it('ignores the slug, the status and the user id sent with a change', function (string $name, string $expectedSlug): void {
    $intruder = User::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('project.update', $this->project), [
            ...editProjectData($this->client, ['name' => $name]),
            'slug' => 'hacked-slug',
            'status' => 'archived',
            'user_id' => $intruder->id,
        ])
        ->assertSessionHasNoErrors();

    expect($this->project->fresh())
        ->name->toBe($name)
        ->slug->toBe($expectedSlug)
        ->status->toBe(ProjectStatus::Active)
        ->user_id->toBe($this->user->id)
        ->and($intruder->projects()->count())->toBe(0);
})->with([
    'with a new name' => ['New Name', 'new-name'],
    'with the same name' => ['Old Name', 'old-name'],
]);

it('lets an archived project be edited and keeps it archived', function (): void {
    $this->project->update(['status' => ProjectStatus::Archived]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('name', 'Renamed Archive')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertPathIs('/projects/renamed-archive')
        ->assertSeeIn('@project-status', 'Archived')
        ->assertVisible('@project-restore')
        ->assertNoJavascriptErrors();

    expect($this->project->fresh())
        ->name->toBe('Renamed Archive')
        ->status->toBe(ProjectStatus::Archived);
});

it('shows HTML saved through the edit form as plain text on the page, in the form and in the list', function (): void {
    $name = '"><img src=x onerror="window.hacked = 1">';
    $description = '</textarea><script>window.hacked = 2</script>';

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->fill('name', $name)
        ->fill('description', $description)
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertSeeIn('main > div h1', $name)
        ->assertSeeIn('@project-description', $description)
        ->click('@project-edit')
        ->assertValue('#name', $name)
        ->assertValue('#description', $description)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    $project = $this->project->fresh();

    expect($project)
        ->name->toBe($name)
        ->description->toBe($description);

    $this->get(route('project.show', $project))
        ->assertOk()
        ->assertDontSee('<img src=x onerror="window.hacked = 1">', false)
        ->assertDontSee('<script>window.hacked = 2</script>', false);

    visit('/projects')
        ->assertSeeIn('@project-card', $name)
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

// The browser counts a line break as 1 character but sends it as 2.
it('saves again a description at the maximum with line breaks, and refuses one character more', function (): void {
    $description = str_repeat('a', 1000)."\n\n".str_repeat('b', 998);

    $this->project->update(['description' => $description]);

    $this->actingAs($this->user);

    visit(route('project.show', $this->project))
        ->click('@project-edit')
        ->press('@project-submit')
        ->assertSee('Project updated!')
        ->assertNoJavascriptErrors();

    $project = $this->project->fresh();

    expect($project->description)->toBe($description);

    $this->patch(route('project.update', $project), editProjectData($this->client, [
        'description' => str_replace("\n", "\r\n", $description).'x',
    ]))->assertSessionHasErrors(['description' => 'The description field must not be greater than 2000 characters.']);

    expect($project->fresh()->getAttributes())->toBe($project->getAttributes());
});
