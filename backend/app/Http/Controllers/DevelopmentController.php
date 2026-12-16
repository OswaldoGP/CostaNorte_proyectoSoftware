<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Extra;
use App\Models\Project;
use App\Models\Stage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** RN22: el cliente consulta el avance y los costos extra, pero no los edita. */
class DevelopmentController extends Controller
{
    public function show(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $isGestor = $user->isGestor();
        $status = $project->status;

        $stages = Stage::where('project_id', $project->id)->orderBy('position')->get();
        $allDone = $stages->isNotEmpty() && $stages->every(fn ($s) => $s->status === 'completada');

        $extras = Extra::where('project_id', $project->id)->where('origin', 'desarrollo')->orderBy('id')->get();

        $deliveryRejection = null;
        if ($status === ProjectStatus::Pagado) {
            $lastRejection = DB::table('audit_logs')
                ->where('project_id', $project->id)
                ->where('action', 'entrega.rechazada')
                ->orderByDesc('id')
                ->first();
            if ($lastRejection) {
                $details = json_decode($lastRejection->details ?? '[]', true) ?: [];
                $deliveryRejection = [
                    'decision' => $details['decision'] ?? 'retener',
                    'reason' => $details['motivo'] ?? null,
                    'created_at' => $lastRejection->created_at,
                ];
            }
        }

        return response()->json([
            'stages' => $stages->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'responsible' => $s->responsible,
                'due_date' => $s->due_date?->toDateString(),
                'position' => $s->position,
                'status' => $s->status,
                'progress' => $s->progress,
                'note' => $s->note,
            ])->values(),
            'progress' => $stages->isEmpty() ? 0 : (int) round($stages->avg('progress')),
            'all_done' => $allDone,
            'extras' => $extras->map(fn ($e) => [
                'id' => $e->id,
                'percent' => (string) $e->percent,
                'amount' => (string) $e->amount,
                'justification' => $e->justification,
                'created_at' => $e->created_at,
            ])->values(),
            'can_plan' => $isGestor && $status === ProjectStatus::AnticipoRecibido,
            'can_manage' => $isGestor && $status === ProjectStatus::EnDesarrollo,
            'can_deliver' => $isGestor && $status === ProjectStatus::Pagado,
            'can_set_preview' => $isGestor && $status === ProjectStatus::Entregado,
            'delivery_rejection' => $deliveryRejection,
            'delivery' => [
                'preview_url' => $project->preview_url,
                'is_public' => (bool) $project->is_public,
                'public_summary' => $project->public_summary,
                'published_at' => $project->published_at,
                // RN28: solo el cliente decide publicar, y solo si esta entregado.
                'can_publish' => $user->id === $project->user_id && $status === ProjectStatus::Entregado,
            ],
        ]);
    }
}
