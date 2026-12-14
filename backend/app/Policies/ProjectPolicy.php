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

    /** Los datos de la solicitud se editan solo antes de cotizar. */
    public function update(User $user, Project $project): Response|bool
    {
        $view = $this->view($user, $project);
        if ($view !== true) {
            return $view;
        }

        return $project->status->isEditable()
            ? true
            : Response::deny('El proyecto ya fue cotizado y no puede editarse. Pide los cambios al gestor.');
    }

    /** RN07: el cliente puede cambiar la divisa mientras el proyecto siga abierto. */
    public function changeCurrency(User $user, Project $project): Response|bool
    {
        $view = $this->view($user, $project);
        if ($view !== true) {
            return $view;
        }

        return $project->status->allowsCurrencyChange()
            ? true
            : Response::deny('Este proyecto ya está cerrado y no admite cambio de divisa.');
    }
}
