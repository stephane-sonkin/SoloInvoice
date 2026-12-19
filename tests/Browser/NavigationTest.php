<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create([
        'business_name' => 'Old Studio',
    ]);
});

it('highlights only the button of the current page', function (string $path, string $current, array $others): void {
    $this->actingAs($this->user);

    $page = visit($path)->on()->desktop();

    $page->assertAttribute($current, 'aria-current', 'page')
        ->assertAttributeDoesntContain($current, 'class', 'btn-outlined');

    foreach ($others as $other) {
        $page->assertAttributeMissing($other, 'aria-current')
            ->assertAttributeContains($other, 'class', 'btn-outlined');
    }
})->with([
    'dashboard' => ['/dashboard', '@nav-dashboard', ['@nav-business', '@nav-profile', '@nav-clients']],
    'business' => ['/business', '@nav-business', ['@nav-dashboard', '@nav-profile', '@nav-clients']],
    'profile' => ['/profile', '@nav-profile', ['@nav-dashboard', '@nav-business', '@nav-clients']],
    'clients' => ['/clients', '@nav-clients', ['@nav-dashboard', '@nav-business', '@nav-profile']],
]);

it('highlights the Clients button on the page of a client', function (): void {
    $client = Client::factory()->for($this->user)->create();

    $this->actingAs($this->user);

    visit(route('client.show', $client))
        ->on()->desktop()
        ->assertAttribute('@nav-clients', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-clients', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard', 'aria-current')
        ->assertAttributeContains('@nav-dashboard', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-business', 'aria-current')
        ->assertAttributeContains('@nav-business', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-profile', 'aria-current')
        ->assertAttributeContains('@nav-profile', 'class', 'btn-outlined');
});

it('highlights only the button of the current page in the mobile menu', function (): void {
    $this->actingAs($this->user);

    visit('/business')
        ->on()->mobile()
        ->click('@nav-toggle')
        ->assertVisible('@nav-mobile')
        ->assertAttribute('@nav-business-mobile', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-business-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard-mobile', 'aria-current')
        ->assertAttributeContains('@nav-dashboard-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-profile-mobile', 'aria-current')
        ->assertAttributeContains('@nav-profile-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-clients-mobile', 'aria-current')
        ->assertAttributeContains('@nav-clients-mobile', 'class', 'btn-outlined');
});

it('highlights only the Clients button in the mobile menu on the client list and on a client page', function (bool $onClientPage): void {
    $client = Client::factory()->for($this->user)->create();

    $this->actingAs($this->user);

    visit($onClientPage ? route('client.show', $client) : '/clients')
        ->on()->mobile()
        ->click('@nav-toggle')
        ->assertVisible('@nav-mobile')
        ->assertAttribute('@nav-clients-mobile', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-clients-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard-mobile', 'aria-current')
        ->assertAttributeContains('@nav-dashboard-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-business-mobile', 'aria-current')
        ->assertAttributeContains('@nav-business-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-profile-mobile', 'aria-current')
        ->assertAttributeContains('@nav-profile-mobile', 'class', 'btn-outlined');
})->with([
    'client list' => [false],
    'client page' => [true],
]);

it('invites the user to complete the business profile when the business name is empty', function (): void {
    $this->user->update(['business_name' => null]);

    $this->actingAs($this->user);

    visit('/dashboard')
        ->assertSee('Complete your business profile')
        ->assertVisible('@profile-invitation')
        ->click('@dashboard-business-link')
        ->assertPathIs('/business');
});

it('does not show the invitation once the business name is filled in', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->assertDontSee('Complete your business profile')
        ->assertMissing('@profile-invitation')
        ->assertMissing('@dashboard-business-link');
});
