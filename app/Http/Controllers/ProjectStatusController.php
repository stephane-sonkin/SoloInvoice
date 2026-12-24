<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\ProjectStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProjectStatusController extends Controller
{
    /**
     * Archive or restore the project.
     */
    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('workWith', $project);

        $data = $request->validate([
            'status' => ['required', Rule::enum(ProjectStatus::class)],
        ]);

        $status = ProjectStatus::from(Arr::string($data, 'status'));

        $project->update(['status' => $status]);

        $message = $status === ProjectStatus::Archived ? 'Project archived!' : 'Project restored!';

        return to_route('project.show', $project)->with('success', $message);
    }
}
