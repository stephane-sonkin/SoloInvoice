<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    $this->user = User::factory()->create([
        'business_name' => 'Old Studio',
        'address' => '1 Old Street',
        'phone' => '506-555-0000',
        'tax_number' => '111111111',
        'default_hourly_rate' => 5000,
        'default_payment_days' => 15,
    ]);
});

it('shows the business form filled with the current business details', function (): void {
    $this->actingAs($this->user);

    visit('/dashboard')
        ->click('@nav-business')
        ->assertPathIs('/business')
        ->assertValue('[name="business_name"]', 'Old Studio')
        ->assertValue('[name="address"]', '1 Old Street')
        ->assertValue('[name="phone"]', '506-555-0000')
        ->assertValue('[name="tax_number"]', '111111111')
        ->assertValue('[name="default_hourly_rate"]', '50.00')
        ->assertValue('[name="default_payment_days"]', '15');
});

it('saves the business details and shows them again in the form', function (): void {
    $this->actingAs($this->user);

    visit('/business')
        ->fill('business_name', 'New Studio')
        ->fill('address', '2 New Street')
        ->fill('phone', '506-555-1111')
        ->fill('tax_number', '222222222')
        ->fill('default_hourly_rate', '85.50')
        ->fill('default_payment_days', '45')
        ->press('@business-submit')
        ->assertPathIs('/business')
        ->assertSee('Your business profile has been updated.')
        ->assertValue('[name="business_name"]', 'New Studio')
        ->assertValue('[name="address"]', '2 New Street')
        ->assertValue('[name="phone"]', '506-555-1111')
        ->assertValue('[name="tax_number"]', '222222222')
        ->assertValue('[name="default_hourly_rate"]', '85.50')
        ->assertValue('[name="default_payment_days"]', '45');

    expect($this->user->fresh())
        ->business_name->toBe('New Studio')
        ->address->toBe('2 New Street')
        ->phone->toBe('506-555-1111')
        ->tax_number->toBe('222222222')
        ->default_hourly_rate->toBe(8550)
        ->default_payment_days->toBe(45);
});

it('stores the typed dollars as cents and shows dollars again', function (string $typed, int $cents, string $shown): void {
    $this->actingAs($this->user);

    visit('/business')
        ->fill('default_hourly_rate', $typed)
        ->press('@business-submit')
        ->assertSee('Your business profile has been updated.')
        ->assertValue('[name="default_hourly_rate"]', $shown);

    expect($this->user->fresh()->default_hourly_rate)->toBe($cents);
})->with([
    '85.50 dollars' => ['85.50', 8550, '85.50'],
    '19.99 dollars (no rounding error)' => ['19.99', 1999, '19.99'],
    'zero dollars' => ['0', 0, '0.00'],
    'whole dollars' => ['100', 10000, '100.00'],
    'the maximum rate' => ['10000', 1000000, '10000.00'],
]);

it('accepts empty optional fields and stores them as null', function (): void {
    $this->actingAs($this->user);

    visit('/business')
        ->fill('address', '')
        ->fill('phone', '')
        ->fill('tax_number', '')
        ->fill('default_hourly_rate', '')
        ->press('@business-submit')
        ->assertPathIs('/business')
        ->assertSee('Your business profile has been updated.')
        ->assertMissing('[data-test^="error-"]')
        ->assertValue('[name="default_hourly_rate"]', '');

    expect($this->user->fresh())
        ->business_name->toBe('Old Studio')
        ->address->toBeNull()
        ->phone->toBeNull()
        ->tax_number->toBeNull()
        ->default_hourly_rate->toBeNull()
        ->default_payment_days->toBe(15);
});

it('puts an already saved hourly rate back to null when the field is emptied', function (): void {
    $this->actingAs($this->user);

    visit('/business')
        ->assertValue('[name="default_hourly_rate"]', '50.00')
        ->fill('default_hourly_rate', '')
        ->press('@business-submit')
        ->assertSee('Your business profile has been updated.');

    expect($this->user->fresh()->default_hourly_rate)->toBeNull();
});

it('gives a new account a payment delay of 30 days', function (): void {
    $newUser = User::factory()->create();

    expect($newUser->fresh())
        ->business_name->toBeNull()
        ->default_hourly_rate->toBeNull()
        ->default_payment_days->toBe(30);

    // fresh() reloads the user, so the database default (30) is present on the model.
    $this->actingAs($newUser->fresh());

    visit('/business')
        ->assertValue('[name="business_name"]', '')
        ->assertValue('[name="default_hourly_rate"]', '')
        ->assertValue('[name="default_payment_days"]', '30');
});

/**
 * These values are not blocked by the browser, so they go through the form.
 */
it('refuses invalid data typed in the form, keeps the typed values and changes nothing', function (array $fields, string $message): void {
    $this->actingAs($this->user);

    $page = visit('/business');

    foreach ($fields as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('@business-submit')
        ->assertPathIs('/business')
        ->assertSee($message);

    foreach ($fields as $field => $value) {
        $page->assertValue('[name="'.$field.'"]', $value);
    }

    expect($this->user->fresh())
        ->business_name->toBe('Old Studio')
        ->address->toBe('1 Old Street')
        ->phone->toBe('506-555-0000')
        ->tax_number->toBe('111111111')
        ->default_hourly_rate->toBe(5000)
        ->default_payment_days->toBe(15);
})->with([
    'business name too long' => [['business_name' => str_repeat('a', 256)], 'The business name field must not be greater than 255 characters.'],
    'address too long' => [['address' => str_repeat('a', 501)], 'The address field must not be greater than 500 characters.'],
    'phone too long' => [['phone' => str_repeat('1', 31)], 'The phone field must not be greater than 30 characters.'],
    'tax number too long' => [['tax_number' => str_repeat('1', 31)], 'The tax number field must not be greater than 30 characters.'],
    'rate above 10000' => [['default_hourly_rate' => '10000.01'], 'The default hourly rate field must not be greater than 10000.'],
    'payment delay above 365' => [['default_payment_days' => '366'], 'The default payment days field must not be greater than 365.'],
]);

/**
 * The browser blocks these values itself (required, type="number", min, step),
 * so the request is sent directly to make sure the server refuses them too.
 */
it('rejects invalid data sent straight to the server and changes nothing', function (array $fields, string $field, string $message): void {
    $data = array_merge([
        'business_name' => 'New Studio',
        'default_hourly_rate' => '85.50',
        'default_payment_days' => '45',
    ], $fields);

    $this->actingAs($this->user)
        ->from('/business')
        ->patch(route('business.update'), $data)
        ->assertRedirect('/business')
        ->assertSessionHasErrors([$field => $message]);

    expect($this->user->fresh())
        ->business_name->toBe('Old Studio')
        ->address->toBe('1 Old Street')
        ->phone->toBe('506-555-0000')
        ->tax_number->toBe('111111111')
        ->default_hourly_rate->toBe(5000)
        ->default_payment_days->toBe(15);
})->with([
    'missing business name' => [['business_name' => ''], 'business_name', 'The business name field is required.'],
    'business name too long' => [['business_name' => str_repeat('a', 256)], 'business_name', 'The business name field must not be greater than 255 characters.'],
    'negative rate' => [['default_hourly_rate' => '-1'], 'default_hourly_rate', 'The default hourly rate field must be at least 0.'],
    'rate that is not a number' => [['default_hourly_rate' => 'abc'], 'default_hourly_rate', 'The default hourly rate field must be a number.'],
    'rate with three decimals' => [['default_hourly_rate' => '85.555'], 'default_hourly_rate', 'The default hourly rate field must have 0-2 decimal places.'],
    'rate above 10000' => [['default_hourly_rate' => '10000.01'], 'default_hourly_rate', 'The default hourly rate field must not be greater than 10000.'],
    'missing payment delay' => [['default_payment_days' => ''], 'default_payment_days', 'The default payment days field is required.'],
    'negative payment delay' => [['default_payment_days' => '-1'], 'default_payment_days', 'The default payment days field must be at least 0.'],
    'payment delay that is not an integer' => [['default_payment_days' => '1.5'], 'default_payment_days', 'The default payment days field must be an integer.'],
    'payment delay above 365' => [['default_payment_days' => '366'], 'default_payment_days', 'The default payment days field must not be greater than 365.'],
]);

it('only updates the account of the logged in user, even when another id is sent', function (): void {
    $other = User::factory()->create([
        'business_name' => 'Other Studio',
        'default_hourly_rate' => 7000,
        'default_payment_days' => 60,
    ]);

    $this->actingAs($this->user)
        ->patch(route('business.update'), [
            'id' => $other->id,
            'user_id' => $other->id,
            'business_name' => 'Hijacked',
            'default_hourly_rate' => '1.00',
            'default_payment_days' => '1',
        ])
        ->assertRedirect(route('business.edit'));

    expect($this->user->fresh())
        ->business_name->toBe('Hijacked')
        ->default_hourly_rate->toBe(100)
        ->default_payment_days->toBe(1)
        ->and($other->fresh())
        ->business_name->toBe('Other Studio')
        ->default_hourly_rate->toBe(7000)
        ->default_payment_days->toBe(60);
});

it('shows an address containing a script tag as plain text in the form', function (): void {
    $this->user->update(['address' => '<script>alert("x")</script>']);

    $this->actingAs($this->user)
        ->get('/business')
        ->assertOk()
        ->assertDontSee('<script>alert("x")</script>', false)
        ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false);

    $this->actingAs($this->user);

    visit('/business')
        ->assertValue('[name="address"]', '<script>alert("x")</script>')
        ->assertNoJavascriptErrors();
});

it('redirects a guest to the login page', function (): void {
    visit('/business')->assertPathIs('/login');
});

it('does not let a guest update a business profile', function (): void {
    $this->patch(route('business.update'), [
        'business_name' => 'Hacker Inc.',
        'default_payment_days' => '30',
    ])->assertRedirect('/login');

    expect($this->user->fresh())
        ->business_name->toBe('Old Studio')
        ->default_hourly_rate->toBe(5000)
        ->default_payment_days->toBe(15);
});

// The browser counts a line break as 1 character but sends it as 2.
it('saves an address filled to the maximum with line breaks', function (): void {
    $address = str_repeat('a', 250)."\n".str_repeat('b', 249);

    $this->actingAs($this->user);

    visit('/business')
        ->fill('address', $address)
        ->assertScript("document.getElementById('address').value.length === 500")
        ->press('@business-submit')
        ->assertSee('Your business profile has been updated.')
        ->assertNoJavascriptErrors();

    expect($this->user->fresh()->address)->toBe($address);
});

it('refuses one character too many in an address with a line break sent straight to the server', function (): void {
    $address = str_repeat('a', 250)."\r\n".str_repeat('b', 250);

    $this->actingAs($this->user)
        ->from('/business')
        ->patch(route('business.update'), [
            'business_name' => 'New Studio',
            'default_payment_days' => '45',
            'address' => $address,
        ])
        ->assertRedirect('/business')
        ->assertSessionHasErrors(['address' => 'The address field must not be greater than 500 characters.'])
        ->assertSessionMissing('success');

    expect($this->user->fresh())
        ->business_name->toBe('Old Studio')
        ->address->toBe('1 Old Street')
        ->default_payment_days->toBe(15);
});
