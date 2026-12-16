<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Currency;
use App\Models\Extra;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** RN10-RN14: solo el gestor genera la cotizacion oficial. */
class QuoteService
{
    public function __construct(
        private QuoteCalculator $calculator,
        private ExchangeRateService $rates,
        private ProjectStatusService $statuses,
    ) {
    }

    /** "Cotizacion estimada" del diagrama: se calcula sin guardar. */
    public function preview(Project $project, string|float|int $base, array $extras): array
    {
        $this->ensureCanQuote($project);

        $currency = Currency::findOrFail($project->currency_id);
        $rate = $this->rates->requireCurrent($currency, 'base_price');
        $calc = $this->calculator->calculate($base, array_column($extras, 'percent'), $rate);
        $this->ensureWithinLimit($calc);

        return $calc + ['currency' => ['code' => $currency->code, 'symbol' => $currency->symbol]];
    }

    /** Cotizacion oficial. Si ya habia una, la reemplaza y exige motivo (RN14). */
    public function create(Project $project, User $gestor, string|float|int $base, array $extras, ?string $reason): Quote
    {
        $this->ensureCanQuote($project);

        $extras = array_values($extras);
        $nextVersion = (int) Quote::where('project_id', $project->id)->max('version') + 1;

        if ($nextVersion > 1 && blank($reason)) {
            throw ValidationException::withMessages([
                'reason' => ['Explica por qué se modifica la cotización.'],
            ]);
        }

        $currency = Currency::findOrFail($project->currency_id);
        $rate = $this->rates->requireCurrent($currency, 'base_price');
        $calc = $this->calculator->calculate($base, array_column($extras, 'percent'), $rate);
        $this->ensureWithinLimit($calc);

        return DB::transaction(function () use ($project, $gestor, $extras, $reason, $nextVersion, $currency, $calc) {
            Quote::where('project_id', $project->id)->where('status', 'vigente')->update(['status' => 'reemplazada']);

            $quote = Quote::create([
                'project_id' => $project->id,
                'version' => $nextVersion,
                'base_price' => $calc['base_price'],
                'extras_amount' => $calc['extras_amount'],
                'exchange_rate' => $calc['exchange_rate'], // RN26: queda fija en esta cotizacion
                'iva_rate' => $calc['iva_rate'],
                'total' => $calc['total'],
                'currency_id' => $currency->id,
                'status' => 'vigente',
                'reason' => filled($reason) ? $reason : null, // RN14: el cliente ve por que cambio la cotizacion
                'created_by' => $gestor->id,
            ]);

            foreach ($extras as $i => $extra) {
                Extra::create([
                    'project_id' => $project->id,
                    'quote_id' => $quote->id,
                    'percent' => $extra['percent'],
                    'amount' => $calc['extra_amounts'][$i],
                    'justification' => $extra['justification'], // RN13
                    'origin' => 'cotizacion',
                    'created_by' => $gestor->id,
                ]);
            }

            if ($project->status === ProjectStatus::Solicitado) {
                $this->statuses->transition($project, ProjectStatus::Cotizado, $gestor);
            }

            AuditLogger::log('cotizacion.creada', $gestor->id, $project->id, [
                'version' => $nextVersion,
                'total' => $calc['total'],
                'divisa' => $currency->code,
                'tasa' => $calc['exchange_rate'],
                'extras_porcentajes' => array_column($extras, 'percent'),
                'motivo' => $reason,
            ]);
            // RN25: cada conversion guarda tasa, fecha y usuario, en orden, sin sobrescribirse.
            AuditLogger::log('divisa.conversion', $gestor->id, $project->id, [
                'origen' => 'cotizacion',
                'de' => 'MXN',
                'a' => $currency->code,
                'tasa' => $calc['exchange_rate'],
                'monto_mxn' => $calc['subtotal_mxn'],
                'monto_convertido' => $calc['subtotal'],
            ]);

            return $quote;
        });
    }

    private function ensureCanQuote(Project $project): void
    {
        if (! in_array($project->status, [ProjectStatus::Solicitado, ProjectStatus::Cotizado], true)) {
            throw ValidationException::withMessages([
                'quote' => ['Solo se puede cotizar un proyecto en estado «Solicitado» o «Cotizado».'],
            ]);
        }

        if ($project->status === ProjectStatus::Cotizado
            && Quote::where('project_id', $project->id)->where('status', 'aceptada')->exists()) {
            throw ValidationException::withMessages([
                'quote' => ['La cotización ya fue aceptada y no puede modificarse.'],
            ]);
        }
    }

    private function ensureWithinLimit(array $calc): void
    {
        if (bccomp($calc['total'], '999999999999.99', 2) === 1) {
            throw ValidationException::withMessages([
                'base_price' => ['El costo total convertido supera el límite máximo permitido.'],
            ]);
        }
    }
}
