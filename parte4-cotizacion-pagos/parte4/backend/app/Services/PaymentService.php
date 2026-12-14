<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** RN15-RN19: anticipo y pago final, siempre en el orden correcto. */
class PaymentService
{
    public function __construct(
        private FinanceService $finance,
        private QuoteCalculator $calculator,
        private ProjectStatusService $statuses,
    ) {
    }

    /** 'anticipo' | 'final' | null segun el estado del proyecto. */
    public function nextPaymentType(Project $project): ?string
    {
        if ($project->status === ProjectStatus::Cotizado && $this->acceptedQuote($project)) {
            return 'anticipo';
        }
        if ($project->status === ProjectStatus::PendientePago) {
            return 'final';
        }

        return null;
    }

    public function register(Project $project, User $gestor, array $data): Payment
    {
        $type = $this->nextPaymentType($project);

        if ($type === null) {
            throw ValidationException::withMessages(['amount' => [
                $project->status === ProjectStatus::Cotizado
                    ? 'El anticipo solo se registra después de que el cliente acepte la cotización vigente.'
                    : 'Solo se registran pagos con el proyecto en «Cotizado» (anticipo) o «Pendiente de pago» (pago final).',
            ]]);
        }

        $quote = $this->acceptedQuote($project);
        $summary = $this->finance->overview($project)['summary'];
        $amount = bcadd($this->calculator->n($data['amount']), '0', 2);   // ya validado a maximo 2 decimales

        if ($type === 'anticipo' && bccomp($amount, $summary['total'], 2) !== -1) {
            throw ValidationException::withMessages(['amount' => [
                'El anticipo debe ser menor al total; el resto se cobra al final.',
            ]]);
        }
        if ($type === 'final' && bccomp($amount, $summary['balance'], 2) === 1) {
            throw ValidationException::withMessages(['amount' => [
                "El monto supera el saldo pendiente ({$summary['balance']} {$summary['currency']['code']}).",
            ]]);
        }

        return DB::transaction(function () use ($project, $gestor, $data, $type, $quote, $amount, $summary) {
            $payment = Payment::create([
                'project_id' => $project->id,
                'quote_id' => $quote->id,
                'type' => $type,
                'amount' => $amount,
                'currency_id' => $quote->currency_id,
                'exchange_rate' => $quote->exchange_rate, // RN16/RN26: tasa historica de la cotizacion
                'paid_at' => $data['paid_at'],
                'invoice_info' => $data['invoice_info'] ?? null,
                'registered_by' => $gestor->id,
            ]);

            AuditLogger::log($type === 'anticipo' ? 'pago.anticipo_registrado' : 'pago.final_registrado', $gestor->id, $project->id, [
                'monto' => $amount,
                'divisa' => $summary['currency']['code'],
                'tasa' => (string) $quote->exchange_rate,
            ]);
            AuditLogger::log('divisa.conversion', $gestor->id, $project->id, [
                'origen' => 'pago',
                'a' => $summary['currency']['code'],
                'tasa' => (string) $quote->exchange_rate,
                'monto' => $amount,
            ]);

            if ($type === 'anticipo') {
                $this->statuses->transition($project, ProjectStatus::AnticipoRecibido, $gestor);
            } else {
                $after = $this->finance->overview($project)['summary'];
                // RN19: "Pagado" solo cuando el total esta cubierto.
                if (bccomp($after['balance'], '0.00', 2) <= 0) {
                    $this->statuses->transition($project, ProjectStatus::Pagado, $gestor);
                }
            }

            return $payment;
        });
    }

    private function acceptedQuote(Project $project): ?Quote
    {
        return Quote::where('project_id', $project->id)->where('status', 'aceptada')->orderByDesc('version')->first();
    }
}
