<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Parte 2: solo lectura con aislamiento (RN04). El CRUD completo llega en la Parte 3. */
class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $projects = Project::query()
            ->visibleTo($request->user())
            ->search($request->query('q'))
            ->with(['currency:id,code,symbol', 'user:id,name'])
            ->latest()
            ->paginate(10);

        return response()->json($projects);
    }

    public function show(Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        return response()->json($project->load(['currency:id,code,symbol', 'user:id,name']));
    }
}
