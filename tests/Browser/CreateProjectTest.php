<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\ProjectStatus;

// Turns off the browser checks (required, min, max, maxlength) so the form reaches the server.
const CREATE_PROJECT_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="project-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

/**
 * The data of a valid project for the given client, with the given changes.
 *
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function validProjectData(Client $client, array $changes = []): array
{
    return [
        'client_id' => (string) $client->id,
        'name' => 'Website Redesign',
        'description' => 'A new look for the shop.',
        'hourly_rate' => '75.50',
        ...$changes,
    ];
}

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
});

it('creates a project with the real form: the chosen client, name, description and rate', function (): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', 'Website Redesign')
        ->fill('description', 'A new look for the shop.')
        ->fill('hourly_rate', '75.50')
        ->press('@project-submit')
        ->assertPathIs('/projects')
        ->assertSee('Project created!')
        ->assertSeeIn('@project-card', 'Website Redesign')
        ->assertSeeIn('@project-card', 'Acme Corp')
        ->assertSeeIn('@project-card', '$75.50 /h')
        ->assertSeeIn('@project-card', 'Active')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(1);

    expect(Project::firstOrFail())
        ->user_id->toBe($this->user->id)
        ->client_id->toBe($this->client->id)
        ->name->toBe('Website Redesign')
        ->slug->toBe('website-redesign')
        ->description->toBe('A new look for the shop.')
        ->hourly_rate->toBe(7550)
        ->status->toBe(ProjectStatus::Active);
});

it('creates a project when the client id arrives as text, the way a browser sends it', function (): void {
    $this->actingAs($this->user)
        ->post(route('project.store'), validProjectData($this->client, ['client_id' => (string) $this->client->id]))
        ->assertRedirect(route('project.index'))
        ->assertSessionHas('success', 'Project created!')
        ->assertSessionHasNoErrors();

    expect($this->user->projects()->count())->toBe(1)
        ->and($this->user->projects()->firstOrFail())
        ->client_id->toBe($this->client->id)
        ->hourly_rate->toBe(7550);
});

it('creates a project with only a client and a name and keeps the other fields empty', function (): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', 'Minimal Project')
        ->press('@project-submit')
        ->assertPathIs('/projects')
        ->assertSee('Project created!')
        ->assertSeeIn('@project-card', 'Minimal Project')
        ->assertSeeIn('@project-card', 'Default rate')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(1);

    expect(Project::firstOrFail())
        ->user_id->toBe($this->user->id)
        ->client_id->toBe($this->client->id)
        ->name->toBe('Minimal Project')
        ->description->toBeNull()
        ->hourly_rate->toBeNull()
        ->status->toBe(ProjectStatus::Active);
});

it('shows the default rate of the business profile on a project without a rate', function (): void {
    $this->user->update(['default_hourly_rate' => 6000]);

    $this->actingAs($this->user)
        ->post(route('project.store'), validProjectData($this->client, ['hourly_rate' => '', 'description' => '']))
        ->assertRedirect(route('project.index'));

    expect(Project::firstOrFail()->hourly_rate)->toBeNull();

    visit('/projects/website-redesign')
        ->assertSeeIn('@project-rate', '$60.00 /h')
        ->assertSeeIn('@project-rate', '(default rate)')
        ->assertNoJavascriptErrors();
});

it('shows "Not set" when neither the project nor the business profile has a rate', function (): void {
    $this->actingAs($this->user)
        ->post(route('project.store'), validProjectData($this->client, ['hourly_rate' => '']))
        ->assertRedirect(route('project.index'));

    expect($this->user->default_hourly_rate)->toBeNull();

    visit('/projects/website-redesign')
        ->assertSeeIn('@project-rate', 'Not set')
        ->assertDontSee('(default rate)')
        ->assertNoJavascriptErrors();
});

it('keeps a rate of 0 as 0 and does not replace it with the default rate', function (): void {
    $this->user->update(['default_hourly_rate' => 6000]);

    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', 'Free Work')
        ->fill('hourly_rate', '0')
        ->press('@project-submit')
        ->assertSee('Project created!')
        ->assertSeeIn('@project-card', '$0.00 /h')
        ->assertDontSee('Default rate');

    expect(Project::firstOrFail()->hourly_rate)->toBe(0);

    visit('/projects/free-work')
        ->assertSeeIn('@project-rate', '$0.00 /h')
        ->assertDontSee('(default rate)')
        ->assertDontSee('$60.00')
        ->assertNoJavascriptErrors();
});

it('stores the rate in cents, rounded correctly', function (string $typed, int $expectedCents): void {
    $this->actingAs($this->user)
        ->post(route('project.store'), validProjectData($this->client, ['hourly_rate' => $typed]))
        ->assertRedirect(route('project.index'))
        ->assertSessionHasNoErrors();

    expect(Project::firstOrFail()->hourly_rate)->toBe($expectedCents);
})->with([
    '19.99' => ['19.99', 1999],
    '0.29' => ['0.29', 29],
    '0.01' => ['0.01', 1],
    '75.5' => ['75.5', 7550],
    '75' => ['75', 7500],
    'the maximum 10000' => ['10000', 1000000],
]);

it('lets two users have a project with the same name', function (): void {
    $other = User::factory()->create();
    $otherClient = Client::factory()->for($other)->create();

    $this->actingAs($other)
        ->post(route('project.store'), validProjectData($otherClient))
        ->assertRedirect(route('project.index'));

    $this->actingAs($this->user)
        ->post(route('project.store'), validProjectData($this->client))
        ->assertRedirect(route('project.index'))
        ->assertSessionHasNoErrors();

    expect($this->user->projects()->count())->toBe(1)
        ->and($other->projects()->count())->toBe(1);
});

it('offers only the clients of the logged in user in the client list, sorted by name', function (): void {
    Client::factory()->for($this->user)->create(['name' => 'Aardvark Ltd']);
    Client::factory()->create(['name' => 'Someone Elses Client']);

    $this->actingAs($this->user);

    $page = visit('/projects')->click('@project-new');

    $options = $page->script("Array.from(document.querySelectorAll('#client_id option')).map((option) => option.textContent.trim())");

    expect($options)->toBe(['Choose a client', 'Aardvark Ltd', 'Acme Corp']);
});

it('shows a client name containing HTML as plain text in the client list', function (): void {
    Client::factory()->for($this->user)->create(['name' => '<img src=x onerror="window.hacked = 1"> Evil']);

    $this->actingAs($this->user)
        ->get('/projects')
        ->assertOk()
        ->assertDontSee('<img src=x onerror=', false);

    $page = visit('/projects')->click('@project-new');

    $options = $page->script("Array.from(document.querySelectorAll('#client_id option')).map((option) => option.textContent.trim())");

    expect($options)->toContain('<img src=x onerror="window.hacked = 1"> Evil');

    $page->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

it('does not create anything when the form is cancelled', function (): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->assertMissing('@modal-create-project')
        ->click('@project-new')
        ->assertVisible('@modal-create-project')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', 'Never Saved')
        ->click('@project-cancel')
        ->assertMissing('@modal-create-project')
        ->assertPathIs('/projects')
        ->assertSee('No projects yet')
        ->assertDontSee('Never Saved');

    expect(Project::count())->toBe(0);
});

it('refuses invalid data typed in the form, shows the error, keeps the typed values and saves nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user);

    $values = validProjectData($this->client, $changes);

    $page = visit('/projects');
    $page->script(CREATE_PROJECT_NO_VALIDATE);
    $page->click('@project-new');

    foreach ($values as $name => $value) {
        if ($name === 'client_id') {
            if ($value !== '') {
                $page->select('client_id', $value);
            }

            continue;
        }

        $page->fill($name, $value);
    }

    $page->press('@project-submit')
        ->assertPathIs('/projects')
        ->assertSeeIn('@error-'.$field, $message)
        ->assertVisible('@modal-create-project');

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    expect(Project::count())->toBe(0);
})->with('invalid project data typed in the form');

it('stops the typing at the maximum length of the name and the description', function (string $field, int $max): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->fill($field, str_repeat('a', $max + 10))
        ->assertScript("document.getElementById('{$field}').value.length === {$max}");
})->with([
    'name' => ['name', 255],
    'description' => ['description', 2000],
]);

/**
 * The browser blocks some of these values itself (required, min, max, number field),
 * so the request is sent directly to make sure the server refuses them too.
 */
it('rejects invalid data sent straight to the server and saves nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user)
        ->from('/projects')
        ->post(route('project.store'), validProjectData($this->client, $changes))
        ->assertRedirect('/projects')
        ->assertSessionHasErrors([$field => $message]);

    expect(Project::count())->toBe(0);
})->with('invalid project data');

it('rejects a client of another user, shows the error and saves nothing', function (): void {
    $other = User::factory()->create();
    $foreignClient = Client::factory()->for($other)->create(['name' => 'Foreign Client']);

    $this->actingAs($this->user)
        ->from('/projects')
        ->post(route('project.store'), validProjectData($foreignClient))
        ->assertRedirect('/projects')
        ->assertSessionHasErrors(['client_id' => 'Please choose a valid client.']);

    expect(Project::count())->toBe(0)
        ->and($foreignClient->projects()->count())->toBe(0);
});

it('does not let a user attach a project to a client of another user through the browser form', function (): void {
    $other = User::factory()->create();
    $foreignClient = Client::factory()->for($other)->create(['name' => 'Foreign Client']);

    $this->actingAs($this->user);

    $page = visit('/projects');
    $page->script(<<<JS
const select = document.getElementById('client_id');
const option = document.createElement('option');
option.value = '{$foreignClient->id}';
option.textContent = 'Forged option';
select.appendChild(option);
JS);

    $page->click('@project-new')
        ->select('client_id', (string) $foreignClient->id)
        ->fill('name', 'Sneaky Project')
        ->press('@project-submit')
        ->assertPathIs('/projects')
        ->assertSeeIn('@error-client_id', 'Please choose a valid client.')
        ->assertVisible('@modal-create-project');

    expect(Project::count())->toBe(0);
});

it('ignores the slug, the status and the user id sent with the form', function (): void {
    $other = User::factory()->create();

    $this->actingAs($this->user)
        ->post(route('project.store'), [
            ...validProjectData($this->client),
            'slug' => 'hacked-slug',
            'status' => 'archived',
            'user_id' => $other->id,
        ])
        ->assertRedirect(route('project.index'))
        ->assertSessionHasNoErrors();

    expect($other->projects()->count())->toBe(0)
        ->and($this->user->projects()->count())->toBe(1)
        ->and($this->user->projects()->firstOrFail())
        ->slug->toBe('website-redesign')
        ->status->toBe(ProjectStatus::Active)
        ->user_id->toBe($this->user->id);
});

it('shows HTML typed in the name and the description as plain text and stores it as typed', function (): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', '<b>Bold</b> Project')
        ->fill('description', '<script>window.hacked = 1</script>')
        ->press('@project-submit')
        ->assertSee('Project created!')
        ->assertSeeIn('@project-card', '<b>Bold</b> Project')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    expect(Project::firstOrFail())
        ->name->toBe('<b>Bold</b> Project')
        ->description->toBe('<script>window.hacked = 1</script>');
});

// The browser counts a line break as 1 character but sends it as 2.
it('saves a description filled to the maximum with line breaks', function (): void {
    $description = str_repeat('a', 1000)."\n\n".str_repeat('b', 998);

    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-new')
        ->select('client_id', (string) $this->client->id)
        ->fill('name', 'Website Redesign')
        ->fill('description', $description)
        ->assertScript("document.getElementById('description').value.length === 2000")
        ->press('@project-submit')
        ->assertSee('Project created!')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(1)
        ->and(Project::firstOrFail()->description)->toBe($description);
});

it('refuses one character too many in a description with a line break sent straight to the server', function (): void {
    $description = str_repeat('a', 1000)."\r\n".str_repeat('b', 1000);

    $this->actingAs($this->user)
        ->from('/projects')
        ->post(route('project.store'), validProjectData($this->client, ['description' => $description]))
        ->assertRedirect('/projects')
        ->assertSessionHasErrors(['description' => 'The description field must not be greater than 2000 characters.'])
        ->assertSessionMissing('success');

    expect(Project::count())->toBe(0);
});

it('shows the form again with an error when a list is sent instead of a client, and saves nothing', function (): void {
    $this->actingAs($this->user)
        ->followingRedirects()
        ->from(route('project.index'))
        ->post(route('project.store'), validProjectData($this->client, ['client_id' => ['1', '2']]))
        ->assertOk()
        ->assertSee('data-test="error-client_id"', false)
        ->assertSee('Please choose a valid client.');

    expect(Project::count())->toBe(0);
});
