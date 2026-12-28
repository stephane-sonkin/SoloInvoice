<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

const CREATE_CLIENT_VALID = [
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
    'company' => 'Acme Inc.',
    'phone' => '506-555-0100',
    'address' => '1 Main Street, Moncton',
    'notes' => 'Pays within 15 days.',
];

// Turns off the browser checks (required, type="email", maxlength) so the form reaches the server.
const CREATE_CLIENT_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="client-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

beforeEach(function (): void {
    $this->user = User::factory()->create();
});

it('creates a client with all the fields and shows it in the list', function (): void {
    $this->actingAs($this->user);

    $page = visit('/clients')->click('@client-new');

    foreach (CREATE_CLIENT_VALID as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('@client-submit')
        ->assertPathIs('/clients')
        ->assertSee('Client created!')
        ->assertSeeIn('@client-card', 'Jane Doe')
        ->assertSeeIn('@client-card', 'Acme Inc.')
        ->assertSeeIn('@client-card', 'jane@example.com')
        ->assertNoJavascriptErrors();

    expect(Client::count())->toBe(1);

    $client = Client::firstOrFail();

    expect($client)
        ->user_id->toBe($this->user->id)
        ->name->toBe('Jane Doe')
        ->email->toBe('jane@example.com')
        ->company->toBe('Acme Inc.')
        ->phone->toBe('506-555-0100')
        ->address->toBe('1 Main Street, Moncton')
        ->notes->toBe('Pays within 15 days.');
});

it('creates a client with only a name and an email and stores the other fields as null', function (): void {
    $this->actingAs($this->user);

    visit('/clients')
        ->click('@client-new')
        ->fill('name', 'Jane Doe')
        ->fill('email', 'jane@example.com')
        ->press('@client-submit')
        ->assertPathIs('/clients')
        ->assertSee('Client created!')
        ->assertSeeIn('@client-card', 'Jane Doe');

    expect(Client::count())->toBe(1);

    expect(Client::firstOrFail())
        ->user_id->toBe($this->user->id)
        ->name->toBe('Jane Doe')
        ->email->toBe('jane@example.com')
        ->company->toBeNull()
        ->phone->toBeNull()
        ->address->toBeNull()
        ->notes->toBeNull();
});

it('creates a client when the data is sent straight to the server', function (): void {
    $this->actingAs($this->user)
        ->post(route('client.store'), CREATE_CLIENT_VALID)
        ->assertRedirect(route('client.index'))
        ->assertSessionHas('success', 'Client created!');

    expect($this->user->clients()->count())->toBe(1);
});

it('lets two users have a client with the same email', function (): void {
    $other = User::factory()->create();
    Client::factory()->for($other)->create(['email' => 'shared@example.com']);

    $this->actingAs($this->user)
        ->post(route('client.store'), [...CREATE_CLIENT_VALID, 'email' => 'shared@example.com'])
        ->assertRedirect(route('client.index'))
        ->assertSessionHasNoErrors();

    expect($this->user->clients()->count())->toBe(1)
        ->and($other->clients()->count())->toBe(1)
        ->and(Client::where('email', 'shared@example.com')->count())->toBe(2);
});

it('shows HTML typed in the name as plain text and stores it as typed', function (): void {
    $this->actingAs($this->user);

    visit('/clients')
        ->click('@client-new')
        ->fill('name', '<b>Bold</b> Client')
        ->fill('email', 'bold@example.com')
        ->press('@client-submit')
        ->assertSee('Client created!')
        ->assertSeeIn('@client-card', '<b>Bold</b> Client')
        ->assertNoJavascriptErrors();

    expect(Client::firstOrFail()->name)->toBe('<b>Bold</b> Client');
});

it('does not create anything when the form is cancelled', function (): void {
    $this->actingAs($this->user);

    visit('/clients')
        ->assertMissing('@modal-create-client')
        ->click('@client-new')
        ->assertVisible('@modal-create-client')
        ->fill('name', 'Jane Doe')
        ->fill('email', 'jane@example.com')
        ->click('@client-cancel')
        ->assertMissing('@modal-create-client')
        ->assertPathIs('/clients')
        ->assertSee('No clients yet');

    expect(Client::count())->toBe(0);
});

it('refuses invalid data typed in the form, shows the error, keeps the typed values and saves nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user);

    $values = [...CREATE_CLIENT_VALID, ...$changes];

    $page = visit('/clients');
    $page->script(CREATE_CLIENT_NO_VALIDATE);
    $page->click('@client-new');

    foreach ($values as $name => $value) {
        $page->fill($name, $value);
    }

    // A text longer than 254 characters is never a valid email either, and only the first
    // message is shown: the max rule itself is checked by the test that sends the request directly.
    $shownMessage = $field === 'email' && str_contains($message, 'greater')
        ? 'The email field must be a valid email address.'
        : $message;

    $page->press('@client-submit')
        ->assertPathIs('/clients')
        ->assertSeeIn('@error-'.$field, $shownMessage)
        ->assertVisible('@modal-create-client');

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    expect(Client::count())->toBe(0);
})->with('invalid client data');

it('stops the typing at the maximum length of each field', function (string $field, int $max): void {
    $this->actingAs($this->user);

    visit('/clients')
        ->click('@client-new')
        ->fill($field, str_repeat('a', $max + 10))
        ->assertScript("document.getElementById('{$field}').value.length === {$max}");
})->with([
    'name' => ['name', 255],
    'email' => ['email', 255],
    'company' => ['company', 255],
    'phone' => ['phone', 30],
    'address' => ['address', 500],
    'notes' => ['notes', 2000],
]);

/**
 * The browser blocks some of these values itself (required, type="email"),
 * so the request is sent directly to make sure the server refuses them too.
 */
it('rejects invalid data sent straight to the server and saves nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user)
        ->from('/clients')
        ->post(route('client.store'), [...CREATE_CLIENT_VALID, ...$changes])
        ->assertRedirect('/clients')
        ->assertSessionHasErrors([$field => $message]);

    expect(Client::count())->toBe(0);
})->with('invalid client data');

// The browser counts a line break as 1 character but sends it as 2.
it('saves an address and notes filled to the maximum with line breaks', function (): void {
    $address = str_repeat('a', 250)."\n".str_repeat('b', 249);
    $notes = str_repeat('c', 1000)."\n\n".str_repeat('d', 998);

    $this->actingAs($this->user);

    visit('/clients')
        ->click('@client-new')
        ->fill('name', 'Jane Doe')
        ->fill('email', 'jane@example.com')
        ->fill('address', $address)
        ->fill('notes', $notes)
        ->assertScript("document.getElementById('address').value.length === 500")
        ->assertScript("document.getElementById('notes').value.length === 2000")
        ->press('@client-submit')
        ->assertSee('Client created!')
        ->assertNoJavascriptErrors();

    expect(Client::count())->toBe(1)
        ->and(Client::firstOrFail())
        ->address->toBe($address)
        ->notes->toBe($notes);
});

it('refuses one character too many in a text with line breaks sent straight to the server', function (string $field, int $max): void {
    $text = str_repeat('a', 10)."\r\n".str_repeat('b', $max - 10);

    $this->actingAs($this->user)
        ->from('/clients')
        ->post(route('client.store'), [...CREATE_CLIENT_VALID, $field => $text])
        ->assertRedirect('/clients')
        ->assertSessionHasErrors([$field => "The {$field} field must not be greater than {$max} characters."])
        ->assertSessionMissing('success');

    expect(Client::count())->toBe(0);
})->with([
    'address' => ['address', 500],
    'notes' => ['notes', 2000],
]);
