<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Str;

class NextInvoiceNumber
{
    /**
     * The next number of the user's series for the year of the issue date, e.g. "2026-001".
     *
     * Call it inside the transaction that creates the invoice, after locking the user.
     *
     * @param  string  $issuedOn  A date written Y-m-d.
     */
    public function handle(User $user, string $issuedOn): string
    {
        $year = Str::before($issuedOn, '-');

        // Compared as numbers, not as text: as text, "999" would come after "1000".
        $highest = $user->invoices()
            ->where('number', 'like', $year.'-%')
            ->get(['number'])
            ->map(fn (Invoice $invoice): int => (int) Str::after($invoice->number, '-'))
            ->max();

        return sprintf('%s-%03d', $year, ($highest ?? 0) + 1);
    }
}
