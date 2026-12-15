<?php

namespace App\Console\Commands;

use App\Services\ReportService;
use Illuminate\Console\Command;

class GenerateAuditReport extends Command
{
    protected $signature = 'reports:generate {--force : Genera el reporte aunque no hayan pasado 3 días (incluye hoy)}';

    protected $description = 'Genera el reporte de auditoría de cotizaciones, conversiones y extras (RN31).';

    public function handle(ReportService $reports): int
    {
        $force = (bool) $this->option('force');
        [$start, $end] = $reports->nextPeriod($force);

        if ($start->gt($end)) {
            $this->info('No hay días nuevos que reportar.');

            return self::SUCCESS;
        }

        $days = (int) $start->diffInDays($end) + 1;
        if (! $force && $days < 3) {
            $this->info("Todavía no se cumplen 3 días desde el último reporte ({$days}).");

            return self::SUCCESS;
        }

        $id = $reports->generate($start, $end);
        $this->info("Reporte #{$id} generado ({$start->toDateString()} a {$end->toDateString()}).");

        return self::SUCCESS;
    }
}
