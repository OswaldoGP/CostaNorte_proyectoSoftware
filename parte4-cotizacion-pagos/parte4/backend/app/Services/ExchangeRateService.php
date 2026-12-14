<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Validation\ValidationException;

/** RN24: tasa configurable por el gestor. Siempre se usa la fila mas reciente. */
class ExchangeRateService
{
    public function current(int $currencyId): ?string
    {
        $rate = ExchangeRate::where('currency_id', $currencyId)->orderByDesc('id')->value('rate');

        return $rate === null ? null : (string) $rate;
    }

    public function requireCurrent(Currency $currency, string $field = 'currency_id'): string
    {
        $rate = $this->current($currency->id);

        if ($rate === null) {
            throw ValidationException::withMessages([
                $field => ["No hay una tasa de cambio configurada para {$currency->code}. Configúrala en la pestaña Divisas."],
            ]);
        }

        return $rate;
    }
}
