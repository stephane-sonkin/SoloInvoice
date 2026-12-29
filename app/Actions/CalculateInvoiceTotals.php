<?php

declare(strict_types=1);

namespace App\Actions;

class CalculateInvoiceTotals
{
    /**
     * Add up the lines of an invoice and compute the tax. All amounts are in cents.
     *
     * @param  array<int, int>  $amounts  The amount of each line.
     * @param  int  $taxRate  In percent.
     * @return array{subtotal: int, tax_rate: int, tax: int, total: int}
     */
    public function handle(array $amounts, int $taxRate): array
    {
        $subtotal = array_sum($amounts);

        // Whole numbers only: adding 50 rounds the tax to the nearest cent.
        $tax = intdiv($subtotal * $taxRate + 50, 100);

        return [
            'subtotal' => $subtotal,
            'tax_rate' => $taxRate,
            'tax' => $tax,
            'total' => $subtotal + $tax,
        ];
    }
}
