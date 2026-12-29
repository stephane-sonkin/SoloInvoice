<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Project;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TimeEntry>
 */
class TimeEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // project_id must stay above user_id: the user is read from the project.
            'project_id' => Project::factory(),
            // The entry belongs to the same user as its project, even with ->for($project).
            'user_id' => fn (array $attributes): ?int => Project::query()->find($attributes['project_id'])?->user_id,
            'worked_on' => fake()->dateTimeBetween('-1 month', 'today')->format('Y-m-d'),
            'minutes' => fake()->numberBetween(1, 32) * 15,
            'description' => fake()->sentence(),
            'billable' => true,
        ];
    }

    /**
     * Indicate that the time is already on an invoice of the same user, for the client of its project.
     */
    public function invoiced(): static
    {
        return $this->state(fn (array $attributes): array => [
            'invoice_line_id' => function (array $attributes): int {
                $project = Project::query()->findOrFail($attributes['project_id']);

                return InvoiceLine::factory()->for(Invoice::factory()->create([
                    'user_id' => $project->user_id,
                    'client_id' => $project->client_id,
                ]))->create()->id;
            },
        ]);
    }

    /**
     * Indicate that the time is not billable.
     */
    public function nonBillable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billable' => false,
        ]);
    }
}
