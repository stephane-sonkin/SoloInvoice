<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Arr;

class LogTime
{
    /**
     * Log time on a project for the given user, from validated data.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, Project $project, User $user): TimeEntry
    {
        return $user->timeEntries()->create([
            'project_id' => $project->id,
            'worked_on' => Arr::string($attributes, 'worked_on'),
            'minutes' => TimeEntry::minutesFromForm($attributes),
            'description' => Arr::string($attributes, 'description'),
            'billable' => (bool) ($attributes['billable'] ?? false),
        ]);
    }
}
