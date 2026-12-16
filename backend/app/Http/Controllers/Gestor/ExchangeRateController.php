<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Services\AuditLogger;
use App\Services\ExchangeRateService;
use App\Support\CountryCurrency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * RN24: la tasa la configura el gestor. RN25: cada cambio es una fila nueva.
 * RN26: las cotizaciones y pagos ya registrados conservan su tasa.
 * La tasa es cuantas unidades de la divisa equivalen a 1 MXN.
 */
class ExchangeRateController extends Controller
{
    public function index(ExchangeRateService $rates): JsonResponse
    {
        $latestIds = DB::table('exchange_rates')
            ->selectRaw('MAX(id) as id')
            ->groupBy('currency_id');

        $latestByCurrency = ExchangeRate::whereIn('id', $latestIds)
            ->get()
            ->keyBy('currency_id');

        $countries = CountryCurrency::countriesByCurrency();
        $current = Currency::orderBy('code')->get()->map(function ($c) use ($latestByCurrency, $countries) {
            $row = $latestByCurrency->get($c->id);

            return [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'symbol' => $c->symbol,
                'country' => $countries[$c->code] ?? null,
                'rate' => $row ? (string) $row->rate : null,
                'updated_at' => $row?->created_at,
            ];
        });

        $history = DB::table('exchange_rates')
            ->join('currencies', 'currencies.id', '=', 'exchange_rates.currency_id')
            ->join('users', 'users.id', '=', 'exchange_rates.set_by')
            ->orderByDesc('exchange_rates.id')
            ->limit(30)
            ->get([
                'exchange_rates.id', 'currencies.code', 'exchange_rates.rate',
                'exchange_rates.created_at', 'users.name as set_by',
            ]);

        return response()->json(['current' => $current, 'history' => $history]);
    }

    public function store(Request $request, ExchangeRateService $rates): JsonResponse
    {
        $data = $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
            'rate' => ['required', 'numeric', 'gt:0', 'max:99999999', 'decimal:0,6'],
        ], [
            'currency_id.required' => 'Elige una divisa.',
            'rate.required' => 'Escribe la tasa.',
            'rate.numeric' => 'La tasa debe ser un número.',
            'rate.gt' => 'La tasa debe ser mayor a cero.',
            'rate.max' => 'La tasa supera el límite máximo permitido.',
            'rate.decimal' => 'Usa máximo 6 decimales.',
        ]);

        $currency = Currency::findOrFail($data['currency_id']);

        if ($currency->code === 'MXN' && (float) $data['rate'] !== 1.0) {
            throw ValidationException::withMessages(['rate' => ['MXN es la divisa base y siempre vale 1.']]);
        }

        $previous = $rates->current($currency->id);

        ExchangeRate::create([
            'currency_id' => $currency->id,
            'rate' => $data['rate'],
            'set_by' => $request->user()->id,
        ]);

        AuditLogger::log('divisa.tasa_configurada', $request->user()->id, null, [
            'divisa' => $currency->code,
            'tasa' => (string) $data['rate'],
            'anterior' => $previous,
        ]);

        return response()->json(['message' => 'Tasa actualizada.'], 201);
    }
}
