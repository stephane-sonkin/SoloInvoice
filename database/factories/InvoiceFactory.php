<?php

declare(strict_types=1);

namespace Database\Factories;

use App\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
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
            // The client belongs to the same user as the invoice, even with ->for($user).
            'client_id' => fn (array $attributes): int => Client::factory()->create([
                'user_id' => $attributes['user_id'],
            ])->id,
            'status' => InvoiceStatus::Draft,
            'issued_on' => today(),
            'due_on' => today()->addDays(30),
            // Computed from the issue date, so create(['issued_on' => ...]) gives the right year.
            'number' => fn (array $attributes): string => sprintf(
                '%s-%03d',
                Date::parse($attributes['issued_on'])->format('Y'),
                fake()->unique()->numberBetween(1, 999),
            ),
            'subtotal' => fake()->numberBetween(1000, 500000),
            'tax_rate' => 0,
            'tax' => 0,
            'total' => fn (array $attributes): int => (int) $attributes['subtotal'] + (int) $attributes['tax'],
        ];
    }

    /**
     * Indicate that the invoice has been sent.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Sent,
        ]);
    }

    /**
     * Indicate that the invoice has been paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Paid,
        ]);
    }

    /**
     * Indicate that the invoice has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InvoiceStatus::Cancelled,
        ]);
    }
}
