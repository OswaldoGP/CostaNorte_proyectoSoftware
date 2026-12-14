<?php

namespace App\Http\Resources;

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
            'can_change_currency' => $this->status->allowsCurrencyChange(),
            'owner' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ]),
            'technologies' => $this->whenLoaded('technologies', fn () => $this->technologies->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'is_suggested' => (bool) $t->pivot->is_suggested,
                'justification' => $t->pivot->justification,
            ])->values()),
            'is_public' => $this->is_public,
            'created_at' => $this->created_at,
        ];
    }
}
