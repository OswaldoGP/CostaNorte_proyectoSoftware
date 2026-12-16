<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** RN08: clasificacion por pais, tecnologias y monto estimado (la cotizacion llega en la Parte 4). */
class ProjectSummaryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'total' => DB::table('projects')->count(),
            'by_status' => DB::table('projects')
                ->select('status', DB::raw('COUNT(*) as total'))
                ->groupBy('status')->get(),
            'by_country' => DB::table('projects')
                ->select('country', DB::raw('COUNT(*) as total'))
                ->groupBy('country')->orderByDesc('total')->get(),
            'by_currency' => DB::table('projects')
                ->join('currencies', 'currencies.id', '=', 'projects.currency_id')
                ->select('currencies.code', DB::raw('COUNT(*) as total'), DB::raw('SUM(projects.client_estimate) as estimate_sum'))
                ->groupBy('currencies.code')->orderByDesc('total')->get(),
            'by_technology' => DB::table('project_technology')
                ->join('technologies', 'technologies.id', '=', 'project_technology.technology_id')
                ->select('technologies.id', 'technologies.name', DB::raw('COUNT(*) as total'))
                ->groupBy('technologies.id', 'technologies.name')->orderByDesc('total')->get(),
            'quoted_by_currency' => DB::table('quotes')
                ->join('currencies', 'currencies.id', '=', 'quotes.currency_id')
                ->whereIn('quotes.status', ['vigente', 'aceptada'])
                ->select('currencies.code', 'currencies.symbol', DB::raw('COUNT(*) as total'), DB::raw('SUM(quotes.total) as amount_sum'))
                ->groupBy('currencies.code', 'currencies.symbol')
                ->orderByDesc('total')
                ->get(),
        ]);
    }
}
