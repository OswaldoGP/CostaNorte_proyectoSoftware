<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** RN32: solo los gestores acceden a los reportes de auditoria (la ruta exige el rol gestor). */
class ReportController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = DB::table('audit_reports')->orderByDesc('id')->limit(50)->get();

        return response()->json($rows->map(function ($r) {
            $s = json_decode($r->summary, true) ?: [];

            return [
                'id' => $r->id,
                'period_start' => $r->period_start,
                'period_end' => $r->period_end,
                'generated_at' => $this->iso($r->generated_at),
                'quotes' => $s['quotes']['count'] ?? 0,
                'conversions' => $s['conversions']['count'] ?? 0,
                'extras' => $s['extras']['count'] ?? 0,
                'anomalies' => count($s['anomalies'] ?? []),
            ];
        })->values());
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $report = DB::table('audit_reports')->where('id', $id)->first();
        abort_unless($report, 404);

        AuditLogger::log('reporte.consultado', $request->user()->id, null, ['reporte_id' => $id]);

        return response()->json([
            'id' => $report->id,
            'period_start' => $report->period_start,
            'period_end' => $report->period_end,
            'generated_at' => $this->iso($report->generated_at),
            'summary' => json_decode($report->summary, true),
        ]);
    }

    /** Generacion manual (la automatica corre cada 3 dias con el scheduler). */
    public function generate(Request $request, ReportService $reports): JsonResponse
    {
        [$start, $end] = $reports->nextPeriod(true);
        $id = $reports->generate($start, $end, $request->user());

        return response()->json(['id' => $id], 201);
    }

    private function iso(string $timestamp): string
    {
        return Carbon::parse($timestamp, 'UTC')->toIso8601String();
    }
}
