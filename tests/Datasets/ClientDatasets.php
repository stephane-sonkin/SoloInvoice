<?php

declare(strict_types=1);

/**
 * Invalid client data, shared by the create and the edit tests.
 * Each entry: [fields to change, field that must show the error, expected message].
 */
dataset('invalid client data', [
    'missing name' => [['name' => ''], 'name', 'The name field is required.'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name', 'The name field must not be greater than 255 characters.'],
    'missing email' => [['email' => ''], 'email', 'The email field is required.'],
    'invalid email' => [['email' => 'not-an-email'], 'email', 'The email field must be a valid email address.'],
    'email too long' => [['email' => 'a@'.implode('.', array_fill(0, 5, str_repeat('b', 60))).'.com'], 'email', 'The email field must not be greater than 255 characters.'],
    'company too long' => [['company' => str_repeat('a', 256)], 'company', 'The company field must not be greater than 255 characters.'],
    'phone too long' => [['phone' => str_repeat('1', 31)], 'phone', 'The phone field must not be greater than 30 characters.'],
    'address too long' => [['address' => str_repeat('a', 501)], 'address', 'The address field must not be greater than 500 characters.'],
    'notes too long' => [['notes' => str_repeat('a', 2001)], 'notes', 'The notes field must not be greater than 2000 characters.'],
]);
