<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Project;
use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create(['business_name' => 'Old Studio']);
    $this->client = Client::factory()->for($this->user)->create();
    $this->project = Project::factory()->for($this->user)->for($this->client)->create();
});

it('highlights only the Projects button on the project list and on a project page on a computer', function (bool $onProjectPage): void {
    $this->actingAs($this->user);

    visit($onProjectPage ? route('project.show', $this->project) : '/projects')
        ->on()->desktop()
        ->assertAttribute('@nav-projects', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-projects', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard', 'aria-current')
        ->assertAttributeContains('@nav-dashboard', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-clients', 'aria-current')
        ->assertAttributeContains('@nav-clients', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-business', 'aria-current')
        ->assertAttributeContains('@nav-business', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-profile', 'aria-current')
        ->assertAttributeContains('@nav-profile', 'class', 'btn-outlined');
})->with([
    'project list' => [false],
    'project page' => [true],
]);

it('highlights only the Projects button in the mobile menu on the project list and on a project page', function (bool $onProjectPage): void {
    $this->actingAs($this->user);

    visit($onProjectPage ? route('project.show', $this->project) : '/projects')
        ->on()->mobile()
        ->click('@nav-toggle')
        ->assertVisible('@nav-mobile')
        ->assertAttribute('@nav-projects-mobile', 'aria-current', 'page')
        ->assertAttributeDoesntContain('@nav-projects-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-dashboard-mobile', 'aria-current')
        ->assertAttributeContains('@nav-dashboard-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-clients-mobile', 'aria-current')
        ->assertAttributeContains('@nav-clients-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-business-mobile', 'aria-current')
        ->assertAttributeContains('@nav-business-mobile', 'class', 'btn-outlined')
        ->assertAttributeMissing('@nav-profile-mobile', 'aria-current')
        ->assertAttributeContains('@nav-profile-mobile', 'class', 'btn-outlined');
})->with([
    'project list' => [false],
    'project page' => [true],
]);

it('does not highlight the Projects button on the other pages', function (string $path): void {
    $this->actingAs($this->user);

    visit($path)
        ->on()->desktop()
        ->assertAttributeMissing('@nav-projects', 'aria-current')
        ->assertAttributeContains('@nav-projects', 'class', 'btn-outlined');
})->with([
    'dashboard' => ['/dashboard'],
    'clients' => ['/clients'],
    'business' => ['/business'],
    'profile' => ['/profile'],
]);

it('goes to the project list from the Projects button on a computer and on a phone', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->on()->desktop()
        ->click('@nav-projects')
        ->assertPathIs('/projects')
        ->assertSee('The work you do for your clients.');

    visit('/dashboard')
        ->on()->mobile()
        ->click('@nav-toggle')
        ->click('@nav-projects-mobile')
        ->assertPathIs('/projects')
        ->assertSee('The work you do for your clients.')
        ->assertNoJavascriptErrors();
});

it('keeps the menu and the pages inside the screen without a horizontal scroll', function (int $width, string $path): void {
    $this->actingAs($this->user);

    $page = visit($path === 'show' ? route('project.show', $this->project) : $path)
        ->resize($width, 900)
        ->assertVisible('@nav')
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true)
        ->assertScript("(() => { const nav = document.querySelector('[data-test=\"nav\"] nav'); return nav.scrollWidth <= nav.clientWidth; })()", true);

    // Below 1024 px the links are in the menu opened by the button; from 1024 px they are in the bar.
    if ($width < 1024) {
        $page->assertVisible('@nav-toggle')
            ->assertMissing('@nav-projects')
            ->click('@nav-toggle')
            ->assertVisible('@nav-projects-mobile')
            ->assertScript('document.documentElement.scrollWidth <= window.innerWidth', true);
    } else {
        $page->assertMissing('@nav-toggle')
            ->assertVisible('@nav-projects')
            ->assertVisible('@nav-logout');
    }

    $page->assertNoJavascriptErrors();
})->with([
    'list at 768 px' => [768, '/projects'],
    'project page at 768 px' => [768, 'show'],
    'list at 1024 px' => [1024, '/projects'],
    'project page at 1024 px' => [1024, 'show'],
]);
