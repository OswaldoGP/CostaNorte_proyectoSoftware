<?php

namespace App\Http\Requests;

use App\Services\TechnologySuggester;
use Illuminate\Validation\Rule;

/** Reglas compartidas por crear y editar (RN05: datos obligatorios). */
class ProjectRules
{
    public static function base(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'software_type' => ['required', Rule::in(TechnologySuggester::types())],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'country' => ['required', 'string', 'max:80'],
            'currency_id' => ['required', 'integer', 'exists:currencies,id', 'exists:exchange_rates,currency_id'],
            'client_estimate' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
            'technology_ids' => ['required', 'array', 'min:1'],
            'technology_ids.*' => ['integer', 'distinct', 'exists:technologies,id'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'string', 'min:7', 'max:25'],
        ];
    }

    public static function messages(): array
    {
        return [
            'name.required' => 'Escribe un nombre para el proyecto.',
            'software_type.required' => 'Elige el tipo de software.',
            'software_type.in' => 'Elige un tipo de software de la lista.',
            'description.required' => 'Describe qué necesitas.',
            'description.min' => 'Cuéntanos un poco más (mínimo 10 caracteres).',
            'country.required' => 'Elige un país.',
            'currency_id.required' => 'Elige una divisa.',
            'currency_id.exists' => 'Esa divisa no existe o no tiene tasa de cambio configurada.',
            'client_estimate.required' => 'Escribe un estimado de precio (es solo una referencia).',
            'client_estimate.numeric' => 'El estimado debe ser un número.',
            'client_estimate.min' => 'El estimado no puede ser negativo.',
            'client_estimate.max' => 'El estimado supera el límite máximo permitido.',
            'client_estimate.decimal' => 'El estimado puede tener máximo 2 decimales.',
            'technology_ids.required' => 'Elige al menos una tecnología.',
            'technology_ids.min' => 'Elige al menos una tecnología.',
            'contact_name.required' => 'Escribe el nombre de contacto.',
            'contact_email.required' => 'Escribe el correo de contacto.',
            'contact_email.email' => 'Escribe un correo válido.',
            'contact_phone.required' => 'Escribe el teléfono de contacto.',
            'contact_phone.min' => 'El teléfono debe tener al menos 7 caracteres.',
            'user_id.required' => 'Elige el cliente dueño del proyecto.',
            'user_id.exists' => 'Ese cliente no existe.',
        ];
    }
}
