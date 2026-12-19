<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Client;
use App\Models\User;

class ClientPolicy
{
    /**
     * Determine whether the user can view, update or delete the client.
     */
    public function workWith(User $user, Client $client): bool
    {
        return $client->user()->is($user);
    }
}
