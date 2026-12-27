<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\LogTime;
use App\Http\Requests\TimeEntryRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TimeEntryController extends Controller
{
    /**
     * Show the form to log time on a project.
     */
    public function create(Project $project): View|RedirectResponse
    {
        Gate::authorize('workWith', $project);

        if ($project->isArchived()) {
            return $this->refuseArchivedProject($project);
        }

        return view('time-entry.create', [
            'project' => $project,
        ]);
    }

    /**
     * Store a newly logged time entry.
     */
    public function store(TimeEntryRequest $request, Project $project, #[CurrentUser] User $user, LogTime $logTime): RedirectResponse
    {
        Gate::authorize('workWith', $project);

        if ($project->isArchived()) {
            return $this->refuseArchivedProject($project);
        }

        $timeEntry = $logTime->handle($request->validated(), $project, $user);

        // The project page highlights the new line of the list.
        return to_route('project.show', $project)
            ->with('success', 'Time logged!')
            ->with('newTimeEntryId', $timeEntry->id);
    }

    private function refuseArchivedProject(Project $project): RedirectResponse
    {
        return to_route('project.show', $project)->with('error', 'This project is archived. Restore it to log time.');
    }
}
