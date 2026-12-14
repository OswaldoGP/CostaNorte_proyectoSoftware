<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isGestor = $this->user()->isGestor();

        return array_merge(ProjectRules::base(), [
            // RN03: el gestor crea el proyecto a nombre de un cliente.
            'user_id' => $isGestor
                ? ['required', 'integer', Rule::exists('users', 'id')->where('role_id', Role::where('name', 'cliente')->value('id'))]
                : ['prohibited'],
        ]);
    }

    public function messages(): array
    {
        return ProjectRules::messages();
    }
}
