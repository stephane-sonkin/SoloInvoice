<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Str;

class GenerateClientSlug
{
    /**
     * Build a URL-friendly slug from a client name, unique among the user's clients.
     *
     * Pass the client being edited as $client so it does not clash with itself.
     */
    public function handle(User $user, string $name, ?Client $client = null): string
    {
        // 200 characters max (the name can be 255), without a trailing dash.
        $base = rtrim(substr(Str::slug($name), 0, 200), '-');

        // A name made only of emojis or symbols gives an empty slug.
        if ($base === '') {
            $base = 'client';
        }

        $slug = $base;
        $number = 2;

        // Only this user's clients count: two users may share the same slug.
        while ($this->isTaken($user, $slug, $client)) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function isTaken(User $user, string $slug, ?Client $client): bool
    {
        $query = $user->clients()->where('slug', $slug);

        // Ignore the client being edited.
        if ($client instanceof Client) {
            $query->whereKeyNot($client->getKey());
        }

        return $query->exists();
    }
}
