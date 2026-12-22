<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateProject;
use App\Http\Requests\ProjectRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(#[CurrentUser] User $user): View
    {
        return view('project.index', [
            'projects' => $user->projects()->with('client')->latest()->get(),
            'clients' => $user->clients()->orderBy('name')->get(),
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
    public function show(Project $project): View
    {
        Gate::authorize('workWith', $project);

        return view('project.show', [
            'project' => $project,
        ]);
    }
}
