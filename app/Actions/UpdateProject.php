<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Arr;

class UpdateProject
{
    /**
     * Update a project of the given user, from validated data.
     *
     * Only the fields of the form are written: the status has its own action.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, Project $project, User $user): void
    {
        $name = Arr::string($attributes, 'name');
        $rate = $attributes['hourly_rate'] ?? null;

        $data = [
            'client_id' => $attributes['client_id'],
            'name' => $name,
            'description' => $attributes['description'] ?? null,
            // The form uses dollars, the database stores cents. round() avoids 19.99 * 100 = 1998.99999.
            // An empty rate stays null (default rate of the profile), 0 stays 0.
            'hourly_rate' => is_numeric($rate) ? (int) round((float) $rate * 100) : null,
        ];

        // The address only changes when the name changes.
        if ($name !== $project->name) {
            $data['slug'] = (new GenerateProjectSlug)->handle($user, $name, $project);
        }

        $project->update($data);
    }
}
