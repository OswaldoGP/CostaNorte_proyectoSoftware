<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    /** RN04: si no es suyo, responde 404 para no revelar que existe. */
    public function view(User $user, Project $project): Response|bool
    {
        if ($user->isGestor() || $project->user_id === $user->id) {
            return true;
        }

        return Response::denyAsNotFound();
    }
}
