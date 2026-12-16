<?php

namespace App\Http\Controllers\Gestor;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\QuoteResource;
use App\Models\Project;
use App\Models\Quote;
use App\Services\AuditLogger;
use App\Services\ProjectStatusService;
use App\Services\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** RN10: solo el gestor genera la cotizacion oficial. RN13: todo extra lleva justificacion. */
class QuoteController extends Controller
{
    public function preview(Request $request, Project $project, QuoteService $quotes): JsonResponse
    {
        $data = $this->validated($request);

        return response()->json($quotes->preview($project, $data['base_price'], $data['extras'] ?? []));
    }

    public function store(Request $request, Project $project, QuoteService $quotes): JsonResponse
    {
        $data = $this->validated($request);

        $quote = $quotes->create($project, $request->user(), $data['base_price'], $data['extras'] ?? [], $data['reason'] ?? null);
        $quote->load(['currency', 'extras', 'creator:id,name']);

        return (new QuoteResource($quote))->response()->setStatusCode(201);
    }

    /** Diagrama: el cliente no acepto y no habra nueva cotizacion -> estado Rechazado. */
    public function closeRejected(Request $request, Project $project, ProjectStatusService $statuses): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);

        $latest = Quote::where('project_id', $project->id)->orderByDesc('version')->first();
        if ($project->status !== ProjectStatus::Cotizado || ! $latest || $latest->status !== 'rechazada') {
            throw ValidationException::withMessages([
                'status' => ['Solo puedes cerrar el proyecto como rechazado cuando el cliente rechazó la cotización.'],
            ]);
        }

        $statuses->transition($project, ProjectStatus::Rechazado, $request->user());
        AuditLogger::log('proyecto.cerrado_rechazado', $request->user()->id, $project->id, [
            'motivo' => $data['reason'] ?? null,
        ]);

        $project->load(['currency', 'user:id,name', 'technologies']);

        return (new ProjectResource($project))->response();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'base_price' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'extras' => ['sometimes', 'array', 'max:10'],
            'extras.*.percent' => ['required', 'numeric', 'gt:0', 'max:100', 'decimal:0,2'],
            'extras.*.justification' => ['required', 'string', 'min:5', 'max:1000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'base_price.required' => 'Escribe el precio base.',
            'base_price.numeric' => 'El precio base debe ser un número.',
            'base_price.gt' => 'El precio base debe ser mayor a cero.',
            'base_price.max' => 'El precio base supera el límite máximo permitido.',
            'base_price.decimal' => 'Usa máximo 2 decimales.',
            'extras.max' => 'Puedes agregar máximo 10 extras por cotización.',
            'extras.*.percent.required' => 'Escribe el porcentaje del extra.',
            'extras.*.percent.numeric' => 'El porcentaje del extra debe ser un número.',
            'extras.*.percent.gt' => 'El porcentaje debe ser mayor a cero.',
            'extras.*.percent.max' => 'El porcentaje no puede pasar de 100.',
            'extras.*.percent.decimal' => 'El porcentaje puede tener máximo 2 decimales.',
            'extras.*.justification.required' => 'Todo extra necesita una justificación escrita.',
            'extras.*.justification.min' => 'La justificación del extra es muy corta.',
            'extras.*.justification.max' => 'La justificación del extra no puede superar los 1,000 caracteres.',
            'reason.max' => 'El motivo del cambio no puede superar los 1,000 caracteres.',
        ]);
    }
}
