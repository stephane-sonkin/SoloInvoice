<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceLine>
 */
class InvoiceLineFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'worked_on' => fake()->dateTimeBetween('-1 month', 'today')->format('Y-m-d'),
            'description' => fake()->sentence(),
            'quantity' => '1.00',
            'unit_price' => fake()->numberBetween(4000, 15000),
            'amount' => fn (array $attributes): int => (int) round((float) $attributes['quantity'] * (int) $attributes['unit_price']),
            'position' => 1,
        ];
    }
}
