<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\LogTime;
use App\Actions\UpdateTimeEntry;
use App\Http\Requests\TimeEntryRequest;
use App\Models\Project;
use App\Models\TimeEntry;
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
            return $this->refuseArchivedProject($project, 'log time');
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
            return $this->refuseArchivedProject($project, 'log time');
        }

        $timeEntry = $logTime->handle($request->validated(), $project, $user);

        // The project page highlights the new line of the list.
        return to_route('project.show', $project)
            ->with('success', 'Time logged!')
            ->with('newTimeEntryId', $timeEntry->id);
    }

    /**
     * Show the form to correct a time entry.
     */
    public function edit(TimeEntry $timeEntry): View|RedirectResponse
    {
        Gate::authorize('workWith', $timeEntry);

        $project = $timeEntry->project()->firstOrFail();

        if ($timeEntry->isInvoiced()) {
            return $this->refuseInvoicedTime($project);
        }

        if ($project->isArchived()) {
            return $this->refuseArchivedProject($project, 'change its time');
        }

        return view('time-entry.edit', [
            'timeEntry' => $timeEntry,
            'project' => $project,
        ]);
    }

    /**
     * Save the correction of a time entry.
     */
    public function update(TimeEntryRequest $request, TimeEntry $timeEntry, UpdateTimeEntry $updateTimeEntry): RedirectResponse
    {
        Gate::authorize('workWith', $timeEntry);

        $project = $timeEntry->project()->firstOrFail();

        if ($timeEntry->isInvoiced()) {
            return $this->refuseInvoicedTime($project);
        }

        if ($project->isArchived()) {
            return $this->refuseArchivedProject($project, 'change its time');
        }

        $updateTimeEntry->handle($request->validated(), $timeEntry);

        // The project page highlights the corrected line of the list.
        return to_route('project.show', $project)
            ->with('success', 'Time updated!')
            ->with('newTimeEntryId', $timeEntry->id);
    }

    /**
     * Delete a time entry.
     */
    public function destroy(TimeEntry $timeEntry): RedirectResponse
    {
        Gate::authorize('workWith', $timeEntry);

        $project = $timeEntry->project()->firstOrFail();

        if ($timeEntry->isInvoiced()) {
            return $this->refuseInvoicedTime($project);
        }

        if ($project->isArchived()) {
            return $this->refuseArchivedProject($project, 'change its time');
        }

        $timeEntry->delete();

        return to_route('project.show', $project)->with('success', 'Time deleted!');
    }

    private function refuseInvoicedTime(Project $project): RedirectResponse
    {
        return to_route('project.show', $project)->with('error', 'This time is on an invoice and cannot be changed.');
    }

    private function refuseArchivedProject(Project $project, string $action): RedirectResponse
    {
        return to_route('project.show', $project)->with('error', "This project is archived. Restore it to {$action}.");
    }
}
