<?php

namespace App\Http\Resources;

use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'software_type' => $this->software_type,
            'description' => $this->description,
            'country' => $this->country,
            'currency' => $this->whenLoaded('currency', fn () => [
                'id' => $this->currency->id,
                'code' => $this->currency->code,
                'symbol' => $this->currency->symbol,
            ]),
            // RN11: referencial, no vinculante.
            'client_estimate' => $this->client_estimate,
            'contact' => [
                'name' => $this->contact_name,
                'email' => $this->contact_email,
                'phone' => $this->contact_phone,
            ],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'editable' => $this->status->isEditable(),
            // RN26: con una cotizacion aceptada, la divisa acordada ya no cambia.
            'can_change_currency' => $this->status->allowsCurrencyChange()
                && ! (array_key_exists('has_accepted_quote', $this->resource->getAttributes())
                    ? (bool) $this->resource->getAttribute('has_accepted_quote')
                    : Quote::where('project_id', $this->id)->where('status', 'aceptada')->exists()),
            'owner' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'technologies' => $this->whenLoaded('technologies', fn () => $this->technologies->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'category' => $t->category,
                'is_suggested' => (bool) $t->pivot->is_suggested,
                'justification' => $t->pivot->justification,
            ])->values()),
            'is_public' => $this->is_public,
            'created_at' => $this->created_at,
        ];
    }
}
