<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;

const EDIT_CLIENT_NEW_VALUES = [
    'name' => 'New Name',
    'email' => 'new@example.com',
    'company' => 'New Company',
    'phone' => '506-555-9999',
    'address' => '2 New Street',
    'notes' => 'New notes.',
];

// Turns off the browser checks (required, type="email", maxlength) so the form reaches the server.
const EDIT_CLIENT_NO_VALIDATE = <<<'JS'
const form = document.querySelector('[data-test="client-form"]');
form.noValidate = true;
form.querySelectorAll('[maxlength]').forEach((field) => field.removeAttribute('maxlength'));
JS;

beforeEach(function (): void {
    $this->user = User::factory()->create();

    $this->client = Client::factory()->for($this->user)->create([
        'name' => 'Old Name',
        'email' => 'old@example.com',
        'company' => 'Old Company',
        'phone' => '506-555-0000',
        'address' => '1 Old Street',
        'notes' => 'Old notes.',
    ]);
});

it('opens the edit form filled with the current details of the client', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->assertMissing('@modal-edit-client')
        ->click('@client-edit')
        ->assertVisible('@modal-edit-client')
        ->assertValue('#name', 'Old Name')
        ->assertValue('#email', 'old@example.com')
        ->assertValue('#company', 'Old Company')
        ->assertValue('#phone', '506-555-0000')
        ->assertValue('#address', '1 Old Street')
        ->assertValue('#notes', 'Old notes.');
});

it('updates the client, shows a message and goes back to the client page', function (): void {
    $this->actingAs($this->user);

    $page = visit(route('client.show', $this->client))->click('@client-edit');

    foreach (EDIT_CLIENT_NEW_VALUES as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('@client-submit')
        ->assertSee('Client updated!')
        ->assertPathIs('/clients/new-name')
        ->assertSeeIn('@client-details', 'new@example.com')
        ->assertSeeIn('@client-company', 'New Company')
        ->assertSeeIn('@client-phone', '506-555-9999')
        ->assertSeeIn('@client-address', '2 New Street')
        ->assertSeeIn('@client-notes', 'New notes.')
        ->assertNoJavascriptErrors();

    expect($this->client->fresh())
        ->user_id->toBe($this->user->id)
        ->name->toBe('New Name')
        ->email->toBe('new@example.com')
        ->company->toBe('New Company')
        ->phone->toBe('506-555-9999')
        ->address->toBe('2 New Street')
        ->notes->toBe('New notes.')
        ->and(Client::count())->toBe(1);
});

it('stores the optional fields as null when they are emptied', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-edit')
        ->fill('company', '')
        ->fill('phone', '')
        ->fill('address', '')
        ->fill('notes', '')
        ->press('@client-submit')
        ->assertSee('Client updated!')
        ->assertMissing('@client-company')
        ->assertMissing('@client-phone')
        ->assertMissing('@client-address')
        ->assertMissing('@client-notes');

    expect($this->client->fresh())
        ->name->toBe('Old Name')
        ->email->toBe('old@example.com')
        ->company->toBeNull()
        ->phone->toBeNull()
        ->address->toBeNull()
        ->notes->toBeNull();
});

it('does not change anything when the edit form is cancelled', function (): void {
    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-edit')
        ->fill('name', 'Typed but cancelled')
        ->click('@client-cancel')
        ->assertMissing('@modal-edit-client')
        ->assertPathIs('/clients/'.$this->client->slug);

    expect($this->client->fresh()->name)->toBe('Old Name');
});

it('refuses invalid data typed in the form, shows the error, keeps the typed values and changes nothing', function (array $changes, string $field, string $message): void {
    $this->actingAs($this->user);

    $values = [...EDIT_CLIENT_NEW_VALUES, ...$changes];

    $page = visit(route('client.show', $this->client));
    $page->script(EDIT_CLIENT_NO_VALIDATE);
    $page->click('@client-edit');

    foreach ($values as $name => $value) {
        $page->fill($name, $value);
    }

    // A text longer than 254 characters is never a valid email either, and only the first
    // message is shown: the max rule itself is checked by the test that sends the request directly.
    $shownMessage = $field === 'email' && str_contains($message, 'greater')
        ? 'The email field must be a valid email address.'
        : $message;

    $page->press('@client-submit')
        ->assertPathIs('/clients/'.$this->client->slug)
        ->assertSeeIn('@error-'.$field, $shownMessage)
        ->assertVisible('@modal-edit-client')
        ->assertMissing('@modal-delete-client');

    foreach ($values as $name => $value) {
        $page->assertValue('#'.$name, $value);
    }

    expect($this->client->fresh())
        ->name->toBe('Old Name')
        ->email->toBe('old@example.com')
        ->company->toBe('Old Company')
        ->phone->toBe('506-555-0000')
        ->address->toBe('1 Old Street')
        ->notes->toBe('Old notes.');
})->with('invalid client data');

/**
 * The browser blocks some of these values itself (required, type="email"),
 * so the request is sent directly to make sure the server refuses them too.
 */
it('rejects invalid data sent straight to the server and changes nothing', function (array $changes, string $field, string $message): void {
    $showUrl = route('client.show', $this->client);

    $this->actingAs($this->user)
        ->from($showUrl)
        ->patch(route('client.update', $this->client), [...EDIT_CLIENT_NEW_VALUES, ...$changes])
        ->assertRedirect($showUrl)
        ->assertSessionHasErrors([$field => $message]);

    expect($this->client->fresh())
        ->name->toBe('Old Name')
        ->email->toBe('old@example.com')
        ->company->toBe('Old Company')
        ->phone->toBe('506-555-0000')
        ->address->toBe('1 Old Street')
        ->notes->toBe('Old notes.');
})->with('invalid client data');

it('keeps the client of the logged in user even when another user id is sent', function (): void {
    $other = User::factory()->create();

    $this->actingAs($this->user)
        ->patch(route('client.update', $this->client), [...EDIT_CLIENT_NEW_VALUES, 'user_id' => $other->id])
        ->assertRedirect(route('client.show', $this->client->fresh()));

    expect($this->client->fresh())
        ->user_id->toBe($this->user->id)
        ->name->toBe('New Name')
        ->and($other->clients()->count())->toBe(0);
});

it('shows HTML in the name and the notes as plain text, also in the edit form', function (): void {
    $this->client->update([
        'name' => '<script>window.hacked = 1</script>',
        'notes' => '<img src=x onerror="window.hacked = 1">',
    ]);

    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-edit')
        ->assertValue('#name', '<script>window.hacked = 1</script>')
        ->assertValue('#notes', '<img src=x onerror="window.hacked = 1">')
        ->assertScript('window.hacked === undefined')
        ->assertNoJavascriptErrors();
});

// The browser counts a line break as 1 character but sends it as 2.
it('saves again an address and notes at the maximum with line breaks, and refuses one character more', function (): void {
    $address = str_repeat('a', 250)."\n".str_repeat('b', 249);
    $notes = str_repeat('c', 1000)."\n\n".str_repeat('d', 998);

    $this->client->update(['address' => $address, 'notes' => $notes]);

    $this->actingAs($this->user);

    visit(route('client.show', $this->client))
        ->click('@client-edit')
        ->press('@client-submit')
        ->assertSee('Client updated!')
        ->assertNoJavascriptErrors();

    $client = $this->client->fresh();

    expect($client)
        ->address->toBe($address)
        ->notes->toBe($notes);

    $this->patch(route('client.update', $client), [...EDIT_CLIENT_NEW_VALUES, 'address' => str_replace("\n", "\r\n", $address).'x'])
        ->assertSessionHasErrors(['address' => 'The address field must not be greater than 500 characters.']);

    $this->patch(route('client.update', $client), [...EDIT_CLIENT_NEW_VALUES, 'notes' => str_replace("\n", "\r\n", $notes).'x'])
        ->assertSessionHasErrors(['notes' => 'The notes field must not be greater than 2000 characters.']);

    expect($client->fresh()->getAttributes())->toBe($client->getAttributes());
});
