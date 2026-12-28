<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TimeEntry;
use App\Models\User;

class TimeEntryPolicy
{
    /**
     * Determine whether the user can update or delete the time entry.
     */
    public function workWith(User $user, TimeEntry $timeEntry): bool
    {
        return $timeEntry->user()->is($user);
    }
}
