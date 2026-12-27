<?php

declare(strict_types=1);

/**
 * Invalid time data, sent straight to the server.
 * Each entry: [fields to change, field that must show the error, expected message].
 */
dataset('invalid time data', [
    'missing date' => [['worked_on' => ''], 'worked_on', 'Please choose a date.'],
    'date in another format' => [['worked_on' => '15/01/2026'], 'worked_on', 'Please choose a valid date.'],
    'date that is text' => [['worked_on' => 'yesterday'], 'worked_on', 'Please choose a valid date.'],
    'date that does not exist' => [['worked_on' => '2026-02-30'], 'worked_on', 'Please choose a valid date.'],
    'date in the future' => [['worked_on' => '2999-01-01'], 'worked_on', 'The date cannot be in the future.'],
    'date sent as a list' => [['worked_on' => ['2026-01-15']], 'worked_on', 'Please choose a valid date.'],
    'empty duration' => [['hours' => '', 'minutes' => ''], 'hours', 'Please enter a duration.'],
    'duration of zero' => [['hours' => '0', 'minutes' => '0'], 'hours', 'Please enter a duration.'],
    'negative hours' => [['hours' => '-1'], 'hours', 'The hours field must be between 0 and 24.'],
    'negative minutes' => [['minutes' => '-15'], 'minutes', 'The minutes field must be between 0 and 59.'],
    '60 minutes' => [['minutes' => '60'], 'minutes', 'The minutes field must be between 0 and 59.'],
    '25 hours' => [['hours' => '25'], 'hours', 'The hours field must be between 0 and 24.'],
    '24 hours and 1 minute' => [['hours' => '24', 'minutes' => '1'], 'hours', 'The duration cannot be more than 24 hours.'],
    'hours that are text' => [['hours' => 'two'], 'hours', 'The hours field must be an integer.'],
    'minutes that are text' => [['minutes' => 'half'], 'minutes', 'The minutes field must be an integer.'],
    'decimal hours' => [['hours' => '1.5'], 'hours', 'The hours field must be an integer.'],
    'decimal minutes' => [['minutes' => '30.5'], 'minutes', 'The minutes field must be an integer.'],
    'hours sent as a list' => [['hours' => ['1']], 'hours', 'The hours field must be an integer.'],
    'minutes sent as a list' => [['minutes' => ['30']], 'minutes', 'The minutes field must be an integer.'],
    'missing description' => [['description' => ''], 'description', 'The description field is required.'],
    'description of 256 characters' => [['description' => str_repeat('a', 256)], 'description', 'The description field must not be greater than 255 characters.'],
    'description sent as a list' => [['description' => ['Design work']], 'description', 'The description field must be a string.'],
    'billable that is a word' => [['billable' => 'yes'], 'billable', 'The billable field must be true or false.'],
    'billable that is another number' => [['billable' => '2'], 'billable', 'The billable field must be true or false.'],
    'billable sent as a list' => [['billable' => ['1']], 'billable', 'The billable field must be true or false.'],
    '00 hours and 00 minutes' => [['hours' => '00', 'minutes' => '00'], 'hours', 'Please enter a duration.'],
    '060 minutes' => [['minutes' => '060'], 'minutes', 'The minutes field must be between 0 and 59.'],
    '025 hours' => [['hours' => '025'], 'hours', 'The hours field must be between 0 and 24.'],
    'very long number of hours' => [['hours' => str_repeat('9', 40)], 'hours', 'The hours field must be between 0 and 24.'],
    'very long number of minutes' => [['minutes' => str_repeat('9', 40)], 'minutes', 'The minutes field must be between 0 and 59.'],
    'description of 256 characters with a line break' => [['description' => str_repeat('a', 200)."\r\n".str_repeat('b', 55)], 'description', 'The description field must not be greater than 255 characters.'],
]);

/**
 * The invalid values a person can type in the form once the browser checks are off.
 */
dataset('invalid time data typed in the form', [
    'missing date' => [['worked_on' => ''], 'worked_on', 'Please choose a date.'],
    'date in the future' => [['worked_on' => '2999-01-01'], 'worked_on', 'The date cannot be in the future.'],
    'duration of zero' => [['hours' => '0', 'minutes' => '0'], 'hours', 'Please enter a duration.'],
    'negative hours' => [['hours' => '-1'], 'hours', 'The hours field must be between 0 and 24.'],
    '25 hours' => [['hours' => '25'], 'hours', 'The hours field must be between 0 and 24.'],
    '60 minutes' => [['minutes' => '60'], 'minutes', 'The minutes field must be between 0 and 59.'],
    '24 hours and 1 minute' => [['hours' => '24', 'minutes' => '1'], 'hours', 'The duration cannot be more than 24 hours.'],
    'missing description' => [['description' => ''], 'description', 'The description field is required.'],
    'description of 256 characters' => [['description' => str_repeat('a', 256)], 'description', 'The description field must not be greater than 255 characters.'],
]);
