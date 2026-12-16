<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Stage;
use App\Services\AuditLogger;
use App\Services\DevelopmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DevelopmentController extends Controller
{
    public function storeStages(Request $request, Project $project, DevelopmentService $development): JsonResponse
    {
        $data = $request->validate([
            'stages' => ['required', 'array', 'min:1', 'max:20'],
            'stages.*.name' => ['required', 'string', 'max:120'],
            'stages.*.responsible' => ['nullable', 'string', 'max:120'],
            'stages.*.due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'stages.required' => 'Agrega al menos una etapa.',
            'stages.min' => 'Agrega al menos una etapa.',
            'stages.*.name.required' => 'Cada etapa necesita un nombre.',
            'stages.*.due_date.date' => 'Escribe una fecha válida.',
            'stages.*.due_date.after_or_equal' => 'La fecha estimada no puede ser pasada.',
        ]);

        $development->addStages($project, $request->user(), $data['stages']);

        return response()->json(['message' => 'Etapas guardadas.'], 201);
    }

    public function updateStage(Request $request, Project $project, Stage $stage, DevelopmentService $development): JsonResponse
    {
        abort_unless($stage->project_id === $project->id, 404);

        $data = $request->validate([
            'status' => ['required', 'in:pendiente,en_progreso,completada'],
            'progress' => ['required_if:status,en_progreso', 'nullable', 'integer', 'min:1', 'max:99'],
            'note' => ['nullable', 'string', 'max:1000'],
            'responsible' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
        ], [
            'status.required' => 'Elige el estado de la etapa.',
            'status.in' => 'Estado de etapa no válido.',
            'progress.required_if' => 'Indica el porcentaje de avance (1 a 99).',
            'progress.min' => 'El avance en progreso va de 1 a 99.',
            'progress.max' => 'El avance en progreso va de 1 a 99.',
        ]);

        $development->updateStage($project, $stage, $request->user(), $data);

        return response()->json(['message' => 'Etapa actualizada.']);
    }

    public function storeExtra(Request $request, Project $project, DevelopmentService $development): JsonResponse
    {
        $data = $request->validate([
            'percent' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            'justification' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'percent.required' => 'Escribe el porcentaje del extra.',
            'percent.numeric' => 'El porcentaje debe ser un número.',
            'percent.gt' => 'El porcentaje debe ser mayor a cero.',
            'percent.max' => 'El porcentaje no puede pasar de 100.',
            'percent.decimal' => 'El porcentaje puede tener máximo 2 decimales.',
            'justification.required' => 'Todo extra necesita una justificación escrita.',
            'justification.min' => 'La justificación del extra es muy corta.',
            'justification.max' => 'La justificación del extra no puede superar los 1,000 caracteres.',
        ]);

        $development->addExtra($project, $request->user(), $data['percent'], $data['justification']);

        return response()->json(['message' => 'Extra agregado.'], 201);
    }

    public function qualityReview(Request $request, Project $project, DevelopmentService $development): JsonResponse
    {
        $data = $request->validate([
            'passed' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], ['passed.required' => 'Indica si la revisión de calidad fue aprobada.']);

        $development->reviewQuality($project, $request->user(), (bool) $data['passed'], $data['notes'] ?? null);

        return response()->json([
            'message' => $data['passed']
                ? 'Revisión aprobada. Se solicitó el pago final.'
                : 'Observaciones registradas.',
        ]);
    }

    public function deliver(Request $request, Project $project, DevelopmentService $development): JsonResponse
    {
        $data = $request->validate([
            'preview_url' => ['nullable', 'url:https', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], ['preview_url.url' => 'Escribe una dirección que empiece con https://']);

        $development->deliver($project, $request->user(), $data['preview_url'] ?? null, $data['note'] ?? null);

        return response()->json(['message' => 'Proyecto entregado.']);
    }

    public function rejectDelivery(Request $request, Project $project, DevelopmentService $development): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:hold,return'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'decision.required' => 'Elige qué hacer con la entrega.',
            'decision.in' => 'Opción de decisión no válida.',
            'reason.required' => 'Explica el motivo por el cual no se entrega el proyecto.',
            'reason.min' => 'El motivo es muy corto (mínimo 5 caracteres).',
        ]);

        $development->rejectDelivery($project, $request->user(), $data['decision'], $data['reason']);

        return response()->json([
            'message' => $data['decision'] === 'return'
                ? 'Entrega rechazada. El proyecto regresó a «En desarrollo».'
                : 'Entrega retenida. Se notificó el motivo al cliente.',
        ]);
    }

    /** Previsualizacion funcional que se mostrara en la vista publica (RN29). */
    public function setPreview(Request $request, Project $project): JsonResponse
    {
        if ($project->status->value !== 'entregado') {
            throw ValidationException::withMessages(['preview_url' => ['La previsualización se registra con el proyecto entregado.']]);
        }

        $data = $request->validate([
            'preview_url' => ['required', 'url:https', 'max:500'],
        ], [
            'preview_url.required' => 'Escribe la dirección de la previsualización.',
            'preview_url.url' => 'Escribe una dirección que empiece con https://',
        ]);

        $project->forceFill(['preview_url' => $data['preview_url']])->save();
        AuditLogger::log('proyecto.previsualizacion_registrada', $request->user()->id, $project->id);

        return response()->json(['message' => 'Previsualización guardada.']);
    }
}
