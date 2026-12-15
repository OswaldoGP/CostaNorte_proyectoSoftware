<?php

namespace App\Services;

use App\Models\ExchangeRate;
use App\Models\Extra;
use App\Models\Quote;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * RN31: reporte cada 3 dias con cotizaciones, conversiones y porcentajes extra.
 * Incluye alertas para detectar anomalias a tiempo. Los umbrales son ajustables.
 */
class ReportService
{
    public const HIGH_EXTRA_PERCENT = 20;      // un extra mayor a este % genera alerta
    public const MANY_QUOTE_VERSIONS = 3;      // proyecto con esta version de cotizacion (o mas) genera alerta
    public const RATE_JUMP_PERCENT = 10;       // cambio de tasa de este % (o mas) genera alerta

    /** @return array{0: Carbon, 1: Carbon} [inicio, fin] del siguiente periodo */
    public function nextPeriod(bool $manual): array
    {
        $last = DB::table('audit_reports')->orderByDesc('period_end')->value('period_end');

        // Automatico: hasta ayer. Manual: incluye hoy.
        $end = $manual ? Carbon::today() : Carbon::yesterday();
        $start = $last ? Carbon::parse($last)->addDay()->startOfDay() : $end->copy()->subDays(2);

        if ($manual && $start->gt($end)) {
            $start = $end->copy();
        }

        return [$start, $end];
    }

    public function generate(CarbonInterface $start, CarbonInterface $end, ?User $by = null): int
    {
        $from = $start->copy()->startOfDay()->toDateTimeString();
        $to = $end->copy()->endOfDay()->toDateTimeString();
        $anomalies = [];

        $summary = [
            'quotes' => $this->quotes($from, $to, $anomalies),
            'conversions' => $this->conversions($from, $to),
            'extras' => $this->extras($from, $to, $anomalies),
            'rates' => $this->rates($from, $to, $anomalies),
            'anomalies' => $anomalies,
            'thresholds' => [
                'extra_percent' => self::HIGH_EXTRA_PERCENT,
                'quote_versions' => self::MANY_QUOTE_VERSIONS,
                'rate_change_percent' => self::RATE_JUMP_PERCENT,
            ],
        ];

        $id = DB::table('audit_reports')->insertGetId([
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'summary' => json_encode($summary, JSON_UNESCAPED_UNICODE),
            'generated_at' => now(),
        ]);

        AuditLogger::log('reporte.generado', $by?->id, null, [
            'reporte_id' => $id,
            'desde' => $start->toDateString(),
            'hasta' => $end->toDateString(),
            'alertas' => count($anomalies),
        ]);

        return $id;
    }

    private function quotes(string $from, string $to, array &$anomalies): array
    {
        $rows = Quote::whereBetween('created_at', [$from, $to])
            ->with(['currency:id,code', 'creator:id,name'])
            ->orderBy('id')
            ->get();

        $totals = [];
        foreach ($rows as $q) {
            $code = $q->currency->code;
            $totals[$code] = bcadd($totals[$code] ?? '0.00', (string) $q->total, 2);

            if ($q->version >= self::MANY_QUOTE_VERSIONS) {
                $anomalies[] = [
                    'type' => 'recotizaciones',
                    'project_id' => $q->project_id,
                    'message' => "El proyecto #{$q->project_id} ya va en la versión {$q->version} de cotización.",
                ];
            }
        }

        return [
            'count' => $rows->count(),
            'total_by_currency' => $totals,
            'items' => $rows->map(fn ($q) => [
                'project_id' => $q->project_id,
                'version' => $q->version,
                'status' => $q->status,
                'currency' => $q->currency->code,
                'exchange_rate' => (string) $q->exchange_rate,
                'total' => (string) $q->total,
                'author' => $q->creator?->name,
            ])->all(),
        ];
    }

    private function conversions(string $from, string $to): array
    {
        $logs = DB::table('audit_logs')
            ->where('action', 'divisa.conversion')
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('id')
            ->get(['project_id', 'details']);

        $ids = $logs->pluck('project_id')->filter()->unique()->all();
        $projectCurrency = $ids
            ? DB::table('projects')
                ->join('currencies', 'currencies.id', '=', 'projects.currency_id')
                ->whereIn('projects.id', $ids)
                ->pluck('currencies.code', 'projects.id')
            : collect();

        $byCurrency = [];
        $byOrigin = [];
        foreach ($logs as $log) {
            $d = json_decode($log->details ?? '[]', true) ?: [];
            $code = $d['a'] ?? ($log->project_id ? ($projectCurrency[$log->project_id] ?? '—') : '—');
            $origin = $d['origen'] ?? 'otro';
            $rate = (float) ($d['tasa'] ?? 0);

            $byOrigin[$origin] = ($byOrigin[$origin] ?? 0) + 1;

            if (! isset($byCurrency[$code])) {
                $byCurrency[$code] = ['count' => 0, 'min_rate' => $rate, 'max_rate' => $rate];
            }
            $byCurrency[$code]['count']++;
            $byCurrency[$code]['min_rate'] = min($byCurrency[$code]['min_rate'], $rate);
            $byCurrency[$code]['max_rate'] = max($byCurrency[$code]['max_rate'], $rate);
        }

        return ['count' => $logs->count(), 'by_currency' => $byCurrency, 'by_origin' => $byOrigin];
    }

    private function extras(string $from, string $to, array &$anomalies): array
    {
        $rows = Extra::whereBetween('created_at', [$from, $to])->orderBy('id')->get();

        foreach ($rows as $e) {
            if ((float) $e->percent > self::HIGH_EXTRA_PERCENT) {
                $anomalies[] = [
                    'type' => 'extra_alto',
                    'project_id' => $e->project_id,
                    'message' => "Extra de {$e->percent}% en el proyecto #{$e->project_id} ({$e->origin}).",
                ];
            }
        }

        return [
            'count' => $rows->count(),
            'average_percent' => $rows->isEmpty() ? 0 : round((float) $rows->avg('percent'), 2),
            'max_percent' => $rows->isEmpty() ? 0 : (float) $rows->max('percent'),
            'items' => $rows->map(fn ($e) => [
                'project_id' => $e->project_id,
                'percent' => (string) $e->percent,
                'origin' => $e->origin,
                'justification' => $e->justification,
            ])->all(),
        ];
    }

    private function rates(string $from, string $to, array &$anomalies): array
    {
        $codes = DB::table('currencies')->pluck('code', 'id');
        $changes = [];

        foreach (ExchangeRate::whereBetween('created_at', [$from, $to])->orderBy('id')->get() as $r) {
            $previous = ExchangeRate::where('currency_id', $r->currency_id)->where('id', '<', $r->id)->orderByDesc('id')->value('rate');
            $change = ($previous !== null && (float) $previous > 0)
                ? round(((float) $r->rate - (float) $previous) / (float) $previous * 100, 2)
                : null;
            $code = $codes[$r->currency_id] ?? '—';

            $changes[] = [
                'currency' => $code,
                'rate' => (string) $r->rate,
                'previous' => $previous !== null ? (string) $previous : null,
                'change_percent' => $change,
            ];

            if ($change !== null && abs($change) >= self::RATE_JUMP_PERCENT) {
                $anomalies[] = [
                    'type' => 'tasa',
                    'project_id' => null,
                    'message' => "La tasa de {$code} cambió {$change}% de una vez.",
                ];
            }
        }

        return ['changes' => $changes];
    }
}
