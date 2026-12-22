<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Determine whether the user can view, update or delete the project.
     */
    public function workWith(User $user, Project $project): bool
    {
        return $project->user()->is($user);
    }
}
