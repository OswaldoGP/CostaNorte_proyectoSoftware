<?php

namespace App\Http\Resources;

use App\Services\QuoteCalculator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lines = app(QuoteCalculator::class)->linesFor($this->resource);

        return [
            'id' => $this->id,
            'version' => $this->version,
            'status' => $this->status,
            'reason' => $this->reason,
            'base_price' => (string) $this->base_price,
            'extras_amount' => (string) $this->extras_amount,
            'subtotal_mxn' => $lines['subtotal_mxn'],
            'exchange_rate' => (string) $this->exchange_rate,
            'subtotal' => $lines['subtotal'],
            'iva_rate' => (string) $this->iva_rate,
            'iva_amount' => $lines['iva_amount'],
            'total' => (string) $this->total,
            'currency' => $this->whenLoaded('currency', fn () => [
                'id' => $this->currency->id,
                'code' => $this->currency->code,
                'symbol' => $this->currency->symbol,
            ]),
            // RN13: los extras de cotizacion y su justificacion son visibles para el cliente (excluye extras de desarrollo).
            'extras' => $this->whenLoaded('extras', fn () => $this->extras
                ->where('origin', 'cotizacion')
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'percent' => (string) $e->percent,
                    'amount' => (string) $e->amount,
                    'justification' => $e->justification,
                    'origin' => $e->origin,
                ])->values()),
            'author' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at,
            'accepted_at' => $this->accepted_at,
        ];
    }
}
