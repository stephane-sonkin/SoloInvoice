<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->client = Client::factory()->for($this->user)->create(['name' => 'Acme Corp']);
});

it('lists the projects of the user from the newest to the oldest', function (): void {
    Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Oldest Project', 'created_at' => now()->subDays(3)]);
    Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Newest Project', 'created_at' => now()->subDay()]);
    Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Middle Project', 'created_at' => now()->subDays(2)]);

    $this->actingAs($this->user);

    $page = visit('/projects')
        ->assertCount('@project-card', 3)
        ->assertMissing('@project-empty');

    $names = $page->script("Array.from(document.querySelectorAll('[data-test=\"project-card\"] h2')).map((title) => title.textContent.trim())");

    expect($names)->toBe(['Newest Project', 'Middle Project', 'Oldest Project']);
});

it('shows only the projects of the logged in user', function (): void {
    Project::factory()->for($this->user)->for($this->client)->create(['name' => 'My Project']);
    Project::factory()->create(['name' => 'Someone Elses Project', 'description' => 'Secret description']);

    $this->actingAs($this->user);

    visit('/projects')
        ->assertCount('@project-card', 1)
        ->assertSee('My Project')
        ->assertDontSee('Someone Elses Project')
        ->assertDontSee('Secret description');
});

it('shows the name, the client, the rate and the status on each card', function (): void {
    Project::factory()->for($this->user)->for($this->client)->create([
        'name' => 'Active Project',
        'hourly_rate' => 8500,
    ]);
    Project::factory()->archived()->for($this->user)->for($this->client)->create([
        'name' => 'Old Project',
        'hourly_rate' => null,
        'created_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user);

    // The archived project is not in the default list: show every project.
    $page = visit('/projects?status=all')->assertCount('@project-card', 2);

    $cards = $page->script("Array.from(document.querySelectorAll('[data-test=\"project-card\"]')).map((card) => card.innerText.replace(/\\s+/g, ' ').trim())");

    expect($cards[0])->toContain('Active Project')->toContain('Active')->toContain('Acme Corp')->toContain('$85.00 /h')
        ->and($cards[1])->toContain('Old Project')->toContain('Archived')->toContain('Acme Corp')->toContain('Default rate');
});

it('shows a message and the New project button when the user has a client but no project', function (): void {
    $this->actingAs($this->user);

    visit('/projects')
        ->assertSee('No projects yet')
        ->assertVisible('@project-empty')
        ->assertMissing('@project-card')
        ->assertMissing('@project-no-client')
        ->assertVisible('@project-new')
        ->assertNoJavascriptErrors();
});

it('invites the user to add a client first and hides the New project button when there is no client', function (): void {
    $userWithoutClient = User::factory()->create();

    // A client of someone else does not count.
    Client::factory()->create();

    $this->actingAs($userWithoutClient);

    visit('/projects')
        ->assertSee('Add a client first')
        ->assertVisible('@project-no-client')
        ->assertMissing('@project-new')
        ->assertMissing('@modal-create-project')
        ->assertMissing('@project-card')
        ->click('@project-no-client-link')
        ->assertPathIs('/clients')
        ->assertNoJavascriptErrors();

    expect(Project::count())->toBe(0);
});

it('shows the details of a project: client link, rate, description and a link back to the list', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create([
        'name' => 'Big Job',
        'description' => 'Everything about the big job.',
        'hourly_rate' => 125000,
    ]);

    $this->actingAs($this->user);

    visit('/projects')
        ->click('@project-card')
        ->assertPathIs('/projects/'.$project->slug)
        ->assertSeeIn('main > div h1', 'Big Job')
        ->assertSeeIn('@project-status', 'Active')
        ->assertSeeIn('@project-client', 'Acme Corp')
        ->assertSeeIn('@project-rate', '$1,250.00 /h')
        ->assertDontSee('(default rate)')
        ->assertSeeIn('@project-description', 'Everything about the big job.')
        ->assertNoJavascriptErrors()
        ->click('@project-back')
        ->assertPathIs('/projects');
});

it('opens the client page from the link on the project page', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user);

    visit(route('project.show', $project))
        ->click('Acme Corp')
        ->assertPathIs('/clients/'.$this->client->slug)
        ->assertSeeIn('main > div h1', 'Acme Corp')
        ->assertNoJavascriptErrors();
});

it('shows the Archived badge on the page of an archived project', function (): void {
    $project = Project::factory()->archived()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user);

    visit(route('project.show', $project))
        ->assertSeeIn('@project-status', 'Archived');
});

it('does not show a description row when the project has no description', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create(['description' => null]);

    $this->actingAs($this->user);

    visit(route('project.show', $project))
        ->assertMissing('@project-description')
        ->assertVisible('@project-details');
});

it('shows names and descriptions containing HTML as plain text in the list and on the page', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create([
        'name' => '<script>window.hacked = 1</script> Evil <img src=x onerror="window.hacked = 2">',
        'description' => '<img src=x onerror="window.hacked = 3"><script>window.hacked = 4</script>',
        'slug' => 'evil',
    ]);

    $this->actingAs($this->user)
        ->get('/projects')
        ->assertOk()
        ->assertDontSee('<script>window.hacked = 1</script>', false)
        ->assertDontSee('<img src=x onerror="window.hacked = 2">', false)
        ->assertSee('&lt;script&gt;window.hacked = 1&lt;/script&gt;', false);

    $this->get(route('project.show', $project))
        ->assertOk()
        ->assertDontSee('<img src=x onerror="window.hacked = 3">', false)
        ->assertDontSee('<script>window.hacked = 4</script>', false)
        ->assertSee('&lt;script&gt;window.hacked = 4&lt;/script&gt;', false);

    visit('/projects')
        ->assertSeeIn('@project-card', '<script>window.hacked = 1</script> Evil')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();

    visit(route('project.show', $project))
        ->assertSeeIn('@project-description', '<script>window.hacked = 4</script>')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

it('shows a client name containing HTML as plain text on the cards and on the project page', function (): void {
    $dangerousClient = Client::factory()->for($this->user)->create(['name' => '<img src=x onerror="window.hacked = 5"> Client']);
    $project = Project::factory()->for($this->user)->for($dangerousClient)->create(['name' => 'Safe Name']);

    $this->actingAs($this->user)
        ->get('/projects')
        ->assertDontSee('<img src=x onerror="window.hacked = 5">', false);

    $this->get(route('project.show', $project))
        ->assertDontSee('<img src=x onerror="window.hacked = 5">', false);

    visit('/projects')
        ->assertSeeIn('@project-card', '<img src=x onerror="window.hacked = 5"> Client')
        ->assertScript('window.hacked === undefined');

    visit(route('project.show', $project))
        ->assertSeeIn('@project-client', '<img src=x onerror="window.hacked = 5"> Client')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});
