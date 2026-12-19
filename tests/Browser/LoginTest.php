<?php

declare(strict_types=1);

use App\Models\User;

it('logs in a user', function (): void {
    $user = User::factory()->create(['password' => 'secret-password']);

    visit('/login')
        ->fill('email', $user->email)
        ->fill('password', 'secret-password')
        ->press('@login-submit')
        ->assertPathIs('/dashboard');

    $this->assertAuthenticated();
});

it('refuses wrong credentials and keeps the visitor logged out', function (string $email, string $password): void {
    User::factory()->create([
        'email' => 'john@example.com',
        'password' => 'secret-password',
    ]);

    visit('/login')
        ->fill('email', $email)
        ->fill('password', $password)
        ->press('@login-submit')
        ->assertPathIs('/login')
        ->assertSee('The email or password is incorrect.');

    $this->assertGuest();
})->with([
    'wrong password' => ['john@example.com', 'wrong-password'],
    'unknown email' => ['unknown@example.com', 'secret-password'],
]);

it('refuses empty fields and keeps the visitor logged out', function (): void {
    visit('/login')
        ->press('@login-submit')
        ->assertPathIs('/login')
        ->assertSee('The email field is required.')
        ->assertSee('The password field is required.');

    $this->assertGuest();
});

it('logs out a user', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/dashboard')
        ->press('@nav-logout')
        ->assertPathIs('/');

    $this->assertGuest();
});

it('redirects a guest from the dashboard to the login page', function (): void {
    visit('/dashboard')->assertPathIs('/login');
});
