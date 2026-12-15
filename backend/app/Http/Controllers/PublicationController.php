<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** RN28: solo el cliente decide publicar su proyecto, y solo cuando esta "Entregado". */
class PublicationController extends Controller
{
    public function publish(Request $request, Project $project): JsonResponse
    {
        $this->guard($request, $project);

        if ($project->status !== ProjectStatus::Entregado) {
            throw ValidationException::withMessages(['public_summary' => ['Solo puedes publicar un proyecto entregado.']]);
        }
        if (blank($project->preview_url)) {
            throw ValidationException::withMessages(['public_summary' => ['El gestor aún no registró la previsualización de tu proyecto.']]);
        }

        $data = $request->validate([
            'public_summary' => ['required', 'string', 'min:20', 'max:600'],
        ], [
            'public_summary.required' => 'Escribe una descripción para la vitrina.',
            'public_summary.min' => 'Cuéntanos un poco más (mínimo 20 caracteres).',
            'public_summary.max' => 'Máximo 600 caracteres.',
        ]);

        $project->forceFill([
            'is_public' => true,
            'public_summary' => $data['public_summary'],
            'published_at' => now(),
        ])->save();

        AuditLogger::log('proyecto.publicado', $request->user()->id, $project->id);

        return response()->json(['message' => 'Proyecto publicado.']);
    }

    public function unpublish(Request $request, Project $project): JsonResponse
    {
        $this->guard($request, $project);

        $project->forceFill(['is_public' => false, 'published_at' => null])->save();
        AuditLogger::log('proyecto.despublicado', $request->user()->id, $project->id);

        return response()->json(['message' => 'El proyecto ya no es público.']);
    }

    private function guard(Request $request, Project $project): void
    {
        Gate::authorize('view', $project);

        if ($request->user()->id !== $project->user_id) {
            abort(403, 'Solo el cliente decide si publica su proyecto.');
        }
    }
}
