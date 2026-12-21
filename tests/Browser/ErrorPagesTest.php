<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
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

it('shows the 419 page to a guest with a link to the home page', function (): void {
    Route::middleware('web')->get('/test-expired', fn () => abort(419));

    $this->get('/test-expired')
        ->assertStatus(419)
        ->assertSee('This page has expired');

    visit('/test-expired')
        ->assertSeeIn('@error-code', '419')
        ->assertSeeIn('@error-title', 'This page has expired')
        ->assertVisible('@nav-login')
        ->assertMissing('@nav-dashboard')
        ->assertSeeIn('@error-button', 'Back to home')
        ->assertNoJavascriptErrors();
});

it('shows the 419 page to a logged in user with a link to the dashboard', function (): void {
    Route::middleware('web')->get('/test-expired', fn () => abort(419));

    $this->actingAs(User::factory()->create());

    $this->get('/test-expired')
        ->assertStatus(419)
        ->assertSee('This page has expired');

    visit('/test-expired')
        ->on()->desktop()
        ->assertSeeIn('@error-code', '419')
        ->assertSeeIn('@error-title', 'This page has expired')
        ->assertVisible('@nav-dashboard')
        ->assertMissing('@nav-login')
        ->assertSeeIn('@error-button', 'Back to dashboard')
        ->assertNoJavascriptErrors();
});

it('sends a user back to the dashboard from the 419 page', function (): void {
    Route::middleware('web')->get('/test-expired', fn () => abort(419));

    $this->actingAs(User::factory()->create());

    visit('/test-expired')
        ->click('@error-button')
        ->assertPathIs('/dashboard');
});

it('shows the 419 page and saves nothing when a form is sent with a wrong security token', function (): void {
    $user = User::factory()->create();

    // Laravel skips the CSRF check while the tests run: pretend to be a normal environment.
    $this->app->detectEnvironment(fn (): string => 'local');

    $this->actingAs($user)
        ->post(route('client.store'), ['name' => 'Jane Doe', 'email' => 'jane@example.com'], ['X-CSRF-TOKEN' => 'wrong-token'])
        ->assertStatus(419)
        ->assertSee('This page has expired')
        ->assertDontSee('CSRF');

    expect($user->clients()->count())->toBe(0);
});

it('shows the 500 page without leaking the detail of the error', function (): void {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/test-crash', fn () => throw new RuntimeException('secret detail'));

    $this->get('/test-crash')
        ->assertStatus(500)
        ->assertSee('Something went wrong')
        ->assertDontSee('secret detail')
        ->assertDontSee('RuntimeException');

    visit('/test-crash')
        ->assertSeeIn('@error-code', '500')
        ->assertSeeIn('@error-title', 'Something went wrong')
        ->assertDontSee('secret detail')
        ->assertDontSee('RuntimeException')
        ->assertSeeIn('@error-button', 'Back to home')
        ->assertNoJavascriptErrors();
});

it('sends the visitor back to the home page from the 500 page', function (): void {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/test-crash', fn () => throw new RuntimeException('secret detail'));

    $this->actingAs(User::factory()->create());

    $this->get('/test-crash')
        ->assertStatus(500)
        ->assertSee('href="/"', false);

    visit('/test-crash')
        ->assertSeeIn('@error-title', 'Something went wrong')
        ->click('@error-button')
        ->assertPathIs('/');
});

it('renders the 500 page without running any SQL query', function (): void {
    $this->actingAs(User::factory()->create());

    $queries = [];
    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $html = view('errors.500')->render();

    expect($html)->toContain('Something went wrong')
        ->and($queries)->toBe([]);
});
