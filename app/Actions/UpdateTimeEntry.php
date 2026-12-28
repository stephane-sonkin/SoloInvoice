<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\TimeEntry;
use Illuminate\Support\Arr;

class UpdateTimeEntry
{
    /**
     * Correct a time entry, from validated data.
     *
     * Only the fields of the form are written: the project and the user never change.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, TimeEntry $timeEntry): void
    {
        $timeEntry->update([
            'worked_on' => Arr::string($attributes, 'worked_on'),
            'minutes' => TimeEntry::minutesFromForm($attributes),
            'description' => Arr::string($attributes, 'description'),
            'billable' => (bool) ($attributes['billable'] ?? false),
        ]);
    }
}
