<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\QueryException;

beforeEach(function (): void {
    $this->user = User::factory()->create();

    $this->client = Client::factory()->for($this->user)->create(['name' => 'Busy Client']);
});

it('still deletes a client that has no project', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->click('@client-delete-confirm')
        ->assertPathIs('/clients')
        ->assertSee('Client deleted!')
        ->assertDontSee('Busy Client')
        ->assertNoJavascriptErrors();

    expect(Client::count())->toBe(0);
});

it('still deletes a client when only other clients of the user have projects', function (): void {
    $otherClient = Client::factory()->for($this->user)->create(['name' => 'Other Client']);
    $project = Project::factory()->for($this->user)->for($otherClient)->create();

    $this->actingAs($this->user)
        ->delete(route('client.destroy', $this->client))
        ->assertRedirect(route('client.index'))
        ->assertSessionHas('success', 'Client deleted!');

    expect(Client::find($this->client->id))->toBeNull()
        ->and(Client::find($otherClient->id))->not->toBeNull()
        ->and($project->fresh())->not->toBeNull();
});

it('refuses to delete a client that has projects, shows why and keeps the client and the project', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create(['name' => 'Running Project']);

    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-delete')
        ->assertVisible('@modal-delete-client')
        ->click('@client-delete-confirm')
        ->assertPathIs('/clients/'.$this->client->slug)
        ->assertSeeIn('@flash-error', 'This client has projects and cannot be deleted.')
        ->assertSeeIn('main > div h1', 'Busy Client')
        ->assertNoJavascriptErrors();

    expect(Client::find($this->client->id))->not->toBeNull()
        ->and(Project::find($project->id))->not->toBeNull()
        ->and(Client::count())->toBe(1)
        ->and(Project::count())->toBe(1);
});

it('refuses to delete a client with projects when the request is sent straight to the server', function (): void {
    $archived = Project::factory()->archived()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user)
        ->delete(route('client.destroy', $this->client))
        ->assertRedirect(route('client.show', $this->client))
        ->assertSessionHas('error', 'This client has projects and cannot be deleted.')
        ->assertSessionMissing('success');

    expect(Client::find($this->client->id))->not->toBeNull()
        ->and(Project::find($archived->id))->not->toBeNull();
});

it('lets the client be deleted again once its project is gone', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create();

    $this->actingAs($this->user)
        ->delete(route('client.destroy', $this->client))
        ->assertSessionHas('error');

    $project->delete();

    $this->delete(route('client.destroy', $this->client))
        ->assertRedirect(route('client.index'))
        ->assertSessionHas('success', 'Client deleted!');

    expect(Client::count())->toBe(0);
});

it('still gives a 404 and keeps everything when another user deletes a client that has projects', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('client.destroy', $this->client))
        ->assertNotFound();

    expect(Client::find($this->client->id))->not->toBeNull()
        ->and(Project::find($project->id))->not->toBeNull();
});

it('has a database that refuses to delete a client that still has projects, even without the application check', function (): void {
    $project = Project::factory()->for($this->user)->for($this->client)->create();

    expect(fn (): ?bool => $this->client->delete())->toThrow(QueryException::class);

    expect(Client::find($this->client->id))->not->toBeNull()
        ->and(Project::find($project->id))->not->toBeNull();
});
