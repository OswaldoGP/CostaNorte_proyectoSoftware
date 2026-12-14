<?php

namespace App\Http\Controllers\Gestor;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ProjectStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Cambio manual de estado. Por ahora solo se permite pedir informacion al cliente;
 * el resto de estados se asigna al cotizar, registrar pagos o avanzar el desarrollo
 * (Partes 4 y 5), para que nadie salte pasos (RN09, RN17, RN19).
 */
class ProjectStatusController extends Controller
{
    public function store(Request $request, Project $project, ProjectStatusService $statuses): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'note' => ['required_if:status,requiere_informacion', 'nullable', 'string', 'max:2000'],
        ], [
            'note.required_if' => 'Explica qué información necesitas del cliente.',
        ]);

        $to = ProjectStatus::from($data['status']);

        if ($to !== ProjectStatus::RequiereInformacion) {
            throw ValidationException::withMessages([
                'status' => ['Ese estado se asigna al cotizar, registrar pagos o actualizar el desarrollo.'],
            ]);
        }

        DB::transaction(function () use ($statuses, $project, $to, $request, $data) {
            $statuses->transition($project, $to, $request->user());

            DB::table('comments')->insert([
                'project_id' => $project->id,
                'user_id' => $request->user()->id,
                'body' => $data['note'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $project->load(['currency', 'user:id,name', 'technologies']);

        return (new ProjectResource($project))->response();
    }
}
