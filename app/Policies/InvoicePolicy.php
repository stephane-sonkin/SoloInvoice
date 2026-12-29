<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Determine whether the user can view the invoice.
     */
    public function workWith(User $user, Invoice $invoice): bool
    {
        return $invoice->user()->is($user);
    }
}
