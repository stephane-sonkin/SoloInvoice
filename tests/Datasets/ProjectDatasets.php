<?php

declare(strict_types=1);

/**
 * Invalid project data, sent straight to the server.
 * Each entry: [fields to change, field that must show the error, expected message].
 * The client_id of a valid project is the id of a client of the user, so the cases about
 * a client of another user are tested apart (they need two users).
 */
dataset('invalid project data', [
    'missing name' => [['name' => ''], 'name', 'The name field is required.'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name', 'The name field must not be greater than 255 characters.'],
    'missing client' => [['client_id' => ''], 'client_id', 'Please choose a client.'],
    'client that does not exist' => [['client_id' => '999999'], 'client_id', 'Please choose a valid client.'],
    'client that is not a number' => [['client_id' => 'abc'], 'client_id', 'Please choose a valid client.'],
    'description too long' => [['description' => str_repeat('a', 2001)], 'description', 'The description field must not be greater than 2000 characters.'],
    'negative rate' => [['hourly_rate' => '-5'], 'hourly_rate', 'The hourly rate field must be at least 0.'],
    'rate above 10000' => [['hourly_rate' => '10000.01'], 'hourly_rate', 'The hourly rate field must not be greater than 10000.'],
    'rate that is not a number' => [['hourly_rate' => 'abc'], 'hourly_rate', 'The hourly rate field must be a number.'],
    'rate with 3 decimals' => [['hourly_rate' => '75.999'], 'hourly_rate', 'The hourly rate field must have 0-2 decimal places.'],
]);

/**
 * The invalid values a person can actually type in the form
 * (a number field refuses letters, and the list only holds real clients).
 */
dataset('invalid project data typed in the form', [
    'missing name' => [['name' => ''], 'name', 'The name field is required.'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name', 'The name field must not be greater than 255 characters.'],
    'missing client' => [['client_id' => ''], 'client_id', 'Please choose a client.'],
    'description too long' => [['description' => str_repeat('a', 2001)], 'description', 'The description field must not be greater than 2000 characters.'],
    'negative rate' => [['hourly_rate' => '-5'], 'hourly_rate', 'The hourly rate field must be at least 0.'],
    'rate above 10000' => [['hourly_rate' => '10000.01'], 'hourly_rate', 'The hourly rate field must not be greater than 10000.'],
    'rate with 3 decimals' => [['hourly_rate' => '75.999'], 'hourly_rate', 'The hourly rate field must have 0-2 decimal places.'],
]);
