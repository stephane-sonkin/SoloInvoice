<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\ProjectStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // The client belongs to the same user as the project, even with ->for($user).
            'client_id' => fn (array $attributes): int => Client::factory()->create([
                'user_id' => $attributes['user_id'],
            ])->id,
            'name' => fake()->words(3, true),
            // Computed from the final name, so create(['name' => ...]) gives the right slug.
            'slug' => fn (array $attributes): string => Str::slug((string) $attributes['name']),
            'description' => fake()->sentence(),
            'hourly_rate' => fake()->numberBetween(4000, 15000),
            'status' => ProjectStatus::Active,
        ];
    }

    /**
     * Indicate that the project is archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Archived,
        ]);
    }
}
