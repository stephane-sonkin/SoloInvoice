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
        // The form sends hours and minutes, the database stores minutes. An empty field counts as 0.
        $hours = $attributes['hours'] ?? 0;
        $minutes = $attributes['minutes'] ?? 0;

        return $user->timeEntries()->create([
            'project_id' => $project->id,
            'worked_on' => Arr::string($attributes, 'worked_on'),
            'minutes' => (is_numeric($hours) ? (int) $hours : 0) * 60 + (is_numeric($minutes) ? (int) $minutes : 0),
            'description' => Arr::string($attributes, 'description'),
            'billable' => (bool) ($attributes['billable'] ?? false),
        ]);
    }
}
