<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

it('registers a new user, logs them in and greets them', function (): void {
    visit('/register')
        ->fill('name', 'John Doe')
        ->fill('email', 'john@example.com')
        ->fill('password', 'secret-password')
        ->press('@register-submit')
        ->assertPathIs('/dashboard')
        ->assertSee('Welcome to SoloInvoice! Your account has been created.');

    $this->assertAuthenticated();

    expect(Auth::user())->toMatchArray([
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);

    expect(User::count())->toBe(1);
});

it('stores the password hashed, never as plain text', function (): void {
    visit('/register')
        ->fill('name', 'John Doe')
        ->fill('email', 'john@example.com')
        ->fill('password', 'secret-password')
        ->press('@register-submit')
        ->assertPathIs('/dashboard');

    $password = User::first()->password;

    expect($password)->not->toBe('secret-password')
        ->and(Hash::check('secret-password', $password))->toBeTrue();
});

it('refuses an invalid registration and creates no account', function (array $fields, string $message): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $page = visit('/register')
        ->fill('name', 'John Doe')
        ->fill('email', 'john@example.com')
        ->fill('password', 'secret-password');

    foreach ($fields as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('@register-submit')
        ->assertPathIs('/register')
        ->assertSee($message);

    $this->assertGuest();

    expect(User::count())->toBe(1);
})->with([
    'missing name' => [['name' => ''], 'The name field is required.'],
    'name too long' => [['name' => str_repeat('a', 256)], 'The name field must not be greater than 255 characters.'],
    'missing email' => [['email' => ''], 'The email field is required.'],
    'email already taken' => [['email' => 'taken@example.com'], 'The email has already been taken.'],
    'missing password' => [['password' => ''], 'The password field is required.'],
    'password too short' => [['password' => 'short'], 'The password field must be at least 8 characters.'],
]);

/**
 * The browser blocks this value itself (type="email"), so the request is sent
 * directly to make sure the server refuses it too.
 */
it('rejects an invalid email sent straight to the server', function (): void {
    $this->from('/register')
        ->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'john123',
            'password' => 'secret-password',
        ])
        ->assertRedirect('/register')
        ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);

    $this->assertGuest();

    expect(User::count())->toBe(0);
});

it('redirects a logged in user to the dashboard', function (): void {
    $this->actingAs(User::factory()->create());

    visit('/register')->assertPathIs('/dashboard');
});

it('shows a name containing HTML as text', function (): void {
    $this->actingAs(User::factory()->create(['name' => '<script>alert("xss")</script>']));

    visit('/dashboard')
        ->assertSee('<script>alert("xss")</script>')
        ->assertNoJavaScriptErrors();
});
