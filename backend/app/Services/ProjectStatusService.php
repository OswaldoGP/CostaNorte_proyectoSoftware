<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Unico punto por donde cambia el estado de un proyecto (RN09).
 * Las Partes 4 y 5 lo usaran al cotizar, registrar pagos y avanzar el desarrollo.
 */
class ProjectStatusService
{
    public function transition(Project $project, ProjectStatus $to, ?User $actor = null): Project
    {
        $from = $project->status;

        if (! $from->canGoTo($to)) {
            throw ValidationException::withMessages([
                'status' => ["No se puede pasar de «{$from->label()}» a «{$to->label()}»."],
            ]);
        }

        $project->update(['status' => $to]);

        AuditLogger::log('proyecto.estado_cambiado', $actor?->id, $project->id, [
            'de' => $from->value,
            'a' => $to->value,
        ]);

        return $project;
    }
}
