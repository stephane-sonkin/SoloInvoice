<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\Route;

it('shows the 404 page to a guest on an unknown address', function (): void {
    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('Page not found');

    visit('/this-page-does-not-exist')
        ->assertSee('Page not found')
        ->assertVisible('@error-page')
        ->assertSeeIn('@error-code', '404')
        ->assertSeeIn('@error-title', 'Page not found')
        ->assertVisible('@nav-login')
        ->assertMissing('@nav-dashboard')
        ->assertSeeIn('@error-button', 'Back to home')
        ->assertNoJavascriptErrors();
});

it('sends a guest back to the home page from the 404 page', function (): void {
    visit('/this-page-does-not-exist')
        ->click('@error-button')
        ->assertPathIs('/');
});

it('shows the 404 page with the logged in menu to a user on an unknown address', function (string $path): void {
    $this->actingAs(User::factory()->create());

    $this->get($path)
        ->assertNotFound()
        ->assertSee('Page not found');

    visit($path)
        ->on()->desktop()
        ->assertSeeIn('@error-code', '404')
        ->assertSeeIn('@error-title', 'Page not found')
        ->assertVisible('@nav-dashboard')
        ->assertMissing('@nav-login')
        ->assertSeeIn('@error-button', 'Back to dashboard')
        ->assertNoJavascriptErrors();
})->with([
    'one segment' => ['/foo'],
    'several segments' => ['/foo/bar'],
]);

it('sends a logged in user back to the dashboard from the 404 page', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/foo/bar')
        ->click('@error-button')
        ->assertPathIs('/dashboard');
});

it('shows the 404 page when the client does not exist', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/clients/999999')
        ->assertNotFound()
        ->assertSee('Page not found');

    visit('/clients/999999')
        ->assertSeeIn('@error-code', '404')
        ->assertSeeIn('@error-title', 'Page not found')
        ->assertVisible('@nav-dashboard')
        ->assertSeeIn('@error-button', 'Back to dashboard')
        ->assertNoJavascriptErrors();
});

it('shows the 403 page without leaking the reason of the refusal', function (): void {
    Route::middleware('web')->get('/test-forbidden', fn () => abort(403, 'secret detail'));

    $this->actingAs(User::factory()->create());

    $this->get('/test-forbidden')
        ->assertForbidden()
        ->assertSee("You can't access this page")
        ->assertDontSee('secret detail');

    visit('/test-forbidden')
        ->assertSeeIn('@error-code', '403')
        ->assertSeeIn('@error-title', "You can't access this page")
        ->assertDontSee('secret detail')
        ->assertVisible('@nav-dashboard')
        ->assertSeeIn('@error-button', 'Back to dashboard')
        ->assertNoJavascriptErrors();
});

it('sends a user back to the dashboard from the 403 page', function (): void {
    Route::middleware('web')->get('/test-forbidden', fn () => abort(403, 'secret detail'));

    $this->actingAs(User::factory()->create());

    visit('/test-forbidden')
        ->click('@error-button')
        ->assertPathIs('/dashboard');
});

it('shows the 403 page to a guest with a link to the home page', function (): void {
    Route::middleware('web')->get('/test-forbidden', fn () => abort(403, 'secret detail'));

    $this->get('/test-forbidden')->assertForbidden();

    visit('/test-forbidden')
        ->assertSeeIn('@error-title', "You can't access this page")
        ->assertDontSee('secret detail')
        ->assertVisible('@nav-login')
        ->assertSeeIn('@error-button', 'Back to home');
});

it('shows the 404 page and keeps the user logged in when the logout address is typed in the bar', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/logout')
        ->assertNotFound()
        ->assertSee('Page not found');

    $this->assertAuthenticatedAs($user);

    visit('/logout')
        ->assertSeeIn('@error-title', 'Page not found')
        ->assertVisible('@nav-dashboard')
        ->assertNoJavascriptErrors();

    $this->assertAuthenticatedAs($user);
    expect(User::count())->toBe(1);
});

it('does not overflow horizontally on a phone', function (): void {
    visit('/this-page-does-not-exist')
        ->on()->mobile()
        ->assertVisible('@error-page')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertNoJavascriptErrors();
});

it('keeps the data of other users untouched when a client page is missing', function (): void {
    $user = User::factory()->create();
    $client = Client::factory()->for($user)->create();

    $this->actingAs($user)->get('/clients/999999')->assertNotFound();

    expect(Client::count())->toBe(1)
        ->and($client->fresh())->not->toBeNull();
});
