<?php

namespace App\Services;

use App\Models\Extra;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Quote;

/** RN20: control de costo total, facturado y anticipos por proyecto. */
class FinanceService
{
    public function __construct(private QuoteCalculator $calculator)
    {
    }

    /** Cotizacion que rige hoy: la aceptada o, si no hay, la vigente. */
    public function activeQuote(Project $project): ?Quote
    {
        return Quote::where('project_id', $project->id)
            ->whereIn('status', ['aceptada', 'vigente'])
            ->with('currency')
            ->orderByRaw("FIELD(status, 'aceptada', 'vigente')")
            ->orderByDesc('version')
            ->first();
    }

    public function overview(Project $project): array
    {
        $quote = $this->activeQuote($project);
        if (! $quote) {
            return ['summary' => null, 'payments' => []];
        }

        $payments = Payment::where('project_id', $project->id)
            ->with('registrar:id,name')
            ->orderBy('paid_at')->orderBy('id')
            ->get();

        // RN23: los extras agregados durante el desarrollo suben el total (con tasa e IVA de la cotizacion).
        $devExtrasMxn = (string) Extra::where('project_id', $project->id)->where('origin', 'desarrollo')->sum('amount');
        $devExtras = $this->calculator->convertWithIva($devExtrasMxn, $quote->exchange_rate, $quote->iva_rate);

        $total = bcadd((string) $quote->total, $devExtras, 2);
        $anticipos = $this->sum($payments->where('type', 'anticipo'));
        $final = $this->sum($payments->where('type', 'final'));
        $paid = bcadd($anticipos, $final, 2);
        // "Facturado": pagos registrados con informacion de facturacion.
        $invoiced = $this->sum($payments->filter(fn ($p) => filled($p->invoice_info)));

        return [
            'summary' => [
                'currency' => ['code' => $quote->currency->code, 'symbol' => $quote->currency->symbol],
                'quote_status' => $quote->status,
                'quote_total' => (string) $quote->total,
                'dev_extras_total' => $devExtras,
                'total' => $total,
                'anticipos' => $anticipos,
                'final_payments' => $final,
                'paid' => $paid,
                'invoiced' => $invoiced,
                'balance' => bcsub($total, $paid, 2),
            ],
            'payments' => $payments->map(fn ($p) => [
                'id' => $p->id,
                'type' => $p->type,
                'amount' => (string) $p->amount,
                'exchange_rate' => (string) $p->exchange_rate,
                'paid_at' => $p->paid_at->toDateString(),
                'invoice_info' => $p->invoice_info,
                'registered_by' => $p->registrar?->name,
            ])->values()->all(),
        ];
    }

    private function sum($payments): string
    {
        return $payments->reduce(fn ($carry, $p) => bcadd($carry, (string) $p->amount, 2), '0.00');
    }
}
