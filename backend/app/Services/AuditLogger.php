<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * RN30: toda accion registra usuario, fecha, accion y proyecto.
 * Solo inserta; la tabla tiene triggers que impiden UPDATE/DELETE.
 */
class AuditLogger
{
    public static function log(string $action, ?int $userId = null, ?int $projectId = null, array $details = []): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => $userId ?? request()->user()?->id,
            'project_id' => $projectId,
            'action' => $action,
            'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip' => request()->ip(),
        ]);
    }
}
