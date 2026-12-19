<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\EmailChanged;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();

    $this->user = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'old-password',
    ]);
});

it('shows the profile form filled with the current account details', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->click('@nav-profile')
        ->assertPathIs('/profile')
        ->assertValue('[name="name"]', 'John Doe')
        ->assertValue('[name="email"]', 'john@example.com');
});

it('updates the name without notifying anyone nor changing the password', function (): void {
    $this->actingAs($this->user);

    visit('/profile')
        ->fill('name', 'Jane Doe')
        ->press('@profile-submit')
        ->assertPathIs('/profile')
        ->assertSee('Your profile has been updated.');

    $user = $this->user->fresh();

    expect($user)
        ->name->toBe('Jane Doe')
        ->email->toBe('john@example.com')
        ->and(Hash::check('old-password', $user->password))->toBeTrue();

    Notification::assertNothingSent();
});

it('updates the email and notifies the old email address', function (): void {
    $this->actingAs($this->user);

    visit('/profile')
        ->fill('email', 'jane@example.com')
        ->press('@profile-submit')
        ->assertPathIs('/profile')
        ->assertSee('Your profile has been updated.');

    expect($this->user->fresh()->email)->toBe('jane@example.com');

    Notification::assertSentOnDemandTimes(EmailChanged::class, 1);

    Notification::assertSentOnDemand(
        EmailChanged::class,
        function (EmailChanged $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'john@example.com'
                && $mail->subject === 'Your email address was changed'
                && str_contains($mail->introLines[0], 'from john@example.com to jane@example.com');
        },
    );
});

it('sends nothing when the email stays the same', function (): void {
    $this->actingAs($this->user);

    visit('/profile')
        ->fill('name', 'Jane Doe')
        ->fill('email', 'john@example.com')
        ->press('@profile-submit')
        ->assertPathIs('/profile')
        ->assertSee('Your profile has been updated.');

    expect($this->user->fresh()->name)->toBe('Jane Doe');

    Notification::assertNothingSent();
});

it('updates the password', function (): void {
    $this->actingAs($this->user);

    visit('/profile')
        ->fill('password', 'new-password')
        ->press('@profile-submit')
        ->assertPathIs('/profile')
        ->assertSee('Your profile has been updated.');

    $password = $this->user->fresh()->password;

    expect(Hash::check('new-password', $password))->toBeTrue()
        ->and(Hash::check('old-password', $password))->toBeFalse();

    Notification::assertNothingSent();
});

it('keeps the current password when the password field is empty', function (): void {
    $this->actingAs($this->user);

    visit('/profile')
        ->fill('name', 'Jane Doe')
        ->fill('password', '')
        ->press('@profile-submit')
        ->assertSee('Your profile has been updated.');

    expect(Hash::check('old-password', $this->user->fresh()->password))->toBeTrue();
});

it('refuses invalid data and changes nothing', function (array $fields, string $message): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->user);

    $page = visit('/profile');

    foreach ($fields as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('@profile-submit')
        ->assertPathIs('/profile')
        ->assertSee($message);

    $user = $this->user->fresh();

    expect($user)
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com')
        ->and(Hash::check('old-password', $user->password))->toBeTrue();

    Notification::assertNothingSent();
})->with([
    'missing name' => [['name' => ''], 'The name field is required.'],
    'missing email' => [['email' => ''], 'The email field is required.'],
    'email taken by another user' => [['email' => 'taken@example.com'], 'The email has already been taken.'],
    'password too short' => [['password' => 'short'], 'The password field must be at least 8 characters.'],
]);

/**
 * The browser blocks this value itself (type="email"), so the request is sent
 * directly to make sure the server refuses it too.
 */
it('rejects an invalid email sent straight to the server', function (): void {
    $this->actingAs($this->user)
        ->from('/profile')
        ->patch(route('profile.update'), [
            'name' => 'Jane Doe',
            'email' => 'not-an-email',
        ])
        ->assertRedirect('/profile')
        ->assertSessionHasErrors(['email' => 'The email field must be a valid email address.']);

    expect($this->user->fresh())
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com');

    Notification::assertNothingSent();
});

it('redirects a guest to the login page', function (): void {
    visit('/profile')->assertPathIs('/login');
});

it('does not let a guest update a profile', function (): void {
    $this->patch(route('profile.update'), [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
    ])->assertRedirect('/login');

    expect($this->user->fresh())
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com');

    Notification::assertNothingSent();
});
