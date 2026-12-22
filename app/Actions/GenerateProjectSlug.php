<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;

class GenerateProjectSlug
{
    /**
     * Build a URL-friendly slug from a project name, unique among the user's projects.
     *
     * Pass the project being edited as $project so it does not clash with itself.
     */
    public function handle(User $user, string $name, ?Project $project = null): string
    {
        // 200 characters max (the name can be 255), without a trailing dash.
        $base = rtrim(substr(Str::slug($name), 0, 200), '-');

        // A name made only of emojis or symbols gives an empty slug.
        if ($base === '') {
            $base = 'project';
        }

        $slug = $base;
        $number = 2;

        // Only this user's projects count: two users may share the same slug.
        while ($this->isTaken($user, $slug, $project)) {
            $slug = $base.'-'.$number;
            $number++;
        }

        return $slug;
    }

    private function isTaken(User $user, string $slug, ?Project $project): bool
    {
        $query = $user->projects()->where('slug', $slug);

        // Ignore the project being edited.
        if ($project instanceof Project) {
            $query->whereKeyNot($project->getKey());
        }

        return $query->exists();
    }
}
