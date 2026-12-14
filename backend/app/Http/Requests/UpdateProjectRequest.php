<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** La divisa no se edita aqui: tiene su propio endpoint (RN07). */
class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return collect(ProjectRules::base())
            ->except('currency_id')
            ->map(fn (array $rules) => array_merge(['sometimes'], $rules))
            ->all();
    }

    public function messages(): array
    {
        return ProjectRules::messages();
    }
}
