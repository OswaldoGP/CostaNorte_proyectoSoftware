<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\Technology;
use App\Services\TechnologySuggester;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    public const COUNTRIES = [
        'México', 'Estados Unidos', 'Canadá', 'Colombia', 'Argentina',
        'Chile', 'Perú', 'España', 'Otro',
    ];

    public function index(): JsonResponse
    {
        return response()->json([
            // Solo divisas con tasa configurada, para poder cotizarlas (RN24).
            'currencies' => Currency::whereIn('id', ExchangeRate::select('currency_id'))
                ->orderBy('code')->get(['id', 'code', 'name', 'symbol']),
            'technologies' => Technology::orderBy('category')->orderBy('name')->get(['id', 'name', 'category']),
            'software_types' => TechnologySuggester::types(),
            'countries' => self::COUNTRIES,
            'statuses' => collect(ProjectStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]),
        ]);
    }
}
