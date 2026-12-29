<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateProject;
use App\Actions\UpdateProject;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Models\TimeEntry;
use App\Models\User;
use App\ProjectStatus;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, #[CurrentUser] User $user): View
    {
        $currentStatus = $request->input('status');

        // Only active projects when there is no filter, or when it is unknown (including ?status[]=x).
        if (! in_array($currentStatus, ['all', ...ProjectStatus::values()], true)) {
            $currentStatus = ProjectStatus::Active->value;
        }

        $projects = $user
            ->projects()
            ->when($currentStatus !== 'all', fn ($query) => $query->where('status', $currentStatus))
            ->with('client')
            ->latest()
            ->get();

        return view('project.index', [
            'projects' => $projects,
            'clients' => $user->clients()->orderBy('name')->get(),
            'currentStatus' => $currentStatus,
            'statusCounts' => Project::statusCounts($user),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProjectRequest $request, #[CurrentUser] User $user, CreateProject $createProject): RedirectResponse
    {
        $createProject->handle($request->validated(), $user);

        return to_route('project.index')->with('success', 'Project created!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project, #[CurrentUser] User $user): View
    {
        Gate::authorize('workWith', $project);

        // The invoice of each entry is loaded at once: the list shows which time is invoiced.
        $timeEntries = $project->timeEntries()->with('invoiceLine.invoice')->orderByDesc('worked_on')->orderByDesc('id')->get();

        return view('project.show', [
            'project' => $project,
            'clients' => $user->clients()->orderBy('name')->get(),
            'timeEntries' => $timeEntries,
            'totalMinutes' => $timeEntries->sum(fn (TimeEntry $timeEntry): int => $timeEntry->minutes),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProjectRequest $request, Project $project, #[CurrentUser] User $user, UpdateProject $updateProject): RedirectResponse
    {
        Gate::authorize('workWith', $project);

        $updateProject->handle($request->validated(), $project, $user);

        return to_route('project.show', $project)->with('success', 'Project updated!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('workWith', $project);

        // A project with logged time cannot be deleted: the hours would be lost.
        if ($project->timeEntries()->exists()) {
            return to_route('project.show', $project)->with('error', 'This project has logged time and cannot be deleted. Archive it instead.');
        }

        $project->delete();

        return to_route('project.index')->with('success', 'Project deleted!');
    }
}
