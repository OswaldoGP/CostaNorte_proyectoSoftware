<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** RN30: consulta del registro de auditoria. No existe edicion ni borrado; solo correcciones nuevas. */
class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'action' => ['nullable', 'string', 'max:60'],
            'project_id' => ['nullable', 'integer'],
            'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select([
                'audit_logs.id', 'audit_logs.action', 'audit_logs.project_id', 'audit_logs.user_id',
                'audit_logs.details', 'audit_logs.ip', 'audit_logs.created_at', 'users.name as user_name',
            ])
            ->orderByDesc('audit_logs.id');

        if (! empty($f['action'])) {
            $query->where('audit_logs.action', $f['action']);
        }
        if (! empty($f['project_id'])) {
            $query->where('audit_logs.project_id', $f['project_id']);
        }
        if (! empty($f['user_id'])) {
            $query->where('audit_logs.user_id', $f['user_id']);
        }
        if (! empty($f['from'])) {
            $query->where('audit_logs.created_at', '>=', Carbon::parse($f['from'])->startOfDay()->toDateTimeString());
        }
        if (! empty($f['to'])) {
            $query->where('audit_logs.created_at', '<=', Carbon::parse($f['to'])->endOfDay()->toDateTimeString());
        }

        $page = $query->paginate(25);

        return response()->json([
            'data' => collect($page->items())->map(fn ($r) => [
                'id' => $r->id,
                'action' => $r->action,
                'project_id' => $r->project_id,
                'user_id' => $r->user_id,
                'user_name' => $r->user_name,
                'details' => $r->details ? json_decode($r->details, true) : null,
                'ip' => $r->ip,
                'created_at' => Carbon::parse($r->created_at, 'UTC')->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
            'actions' => DB::table('audit_logs')->distinct()->orderBy('action')->pluck('action'),
        ]);
    }

    /** "Un error se corrige con un nuevo registro": se agrega una correccion que apunta al original. */
    public function correct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'audit_log_id' => ['required', 'integer', 'exists:audit_logs,id'],
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'audit_log_id.exists' => 'Ese registro no existe.',
            'note.required' => 'Explica qué se corrige.',
            'note.min' => 'La nota es muy corta.',
        ]);

        $original = DB::table('audit_logs')->where('id', $data['audit_log_id'])->first();

        AuditLogger::log('auditoria.correccion', $request->user()->id, $original->project_id, [
            'corrige_registro' => $original->id,
            'accion_original' => $original->action,
            'nota' => $data['note'],
        ]);

        return response()->json(['message' => 'Corrección registrada.'], 201);
    }
}
