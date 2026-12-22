<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Arr;

class CreateProject
{
    /**
     * Create a project for the given user, from validated data.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, User $user): Project
    {
        $name = Arr::string($attributes, 'name');
        $rate = $attributes['hourly_rate'] ?? null;

        return $user->projects()->create([
            'client_id' => $attributes['client_id'],
            'name' => $name,
            'slug' => (new GenerateProjectSlug)->handle($user, $name),
            'description' => $attributes['description'] ?? null,
            // The form uses dollars, the database stores cents. round() avoids 19.99 * 100 = 1998.99999.
            // An empty rate stays null (default rate of the profile), 0 stays 0.
            'hourly_rate' => is_numeric($rate) ? (int) round((float) $rate * 100) : null,
        ]);
    }
}
