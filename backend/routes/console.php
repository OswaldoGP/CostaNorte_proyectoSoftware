<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RN31: cada dia se revisa si ya pasaron 3 dias desde el ultimo reporte.
// (Un cron "cada 3 dias" se desfasa al cambiar de mes.)
Schedule::command('reports:generate')->dailyAt('06:00')->withoutOverlapping();
