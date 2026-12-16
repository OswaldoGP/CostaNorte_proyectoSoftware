<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** El tipo (anticipo o final) lo decide el estado del proyecto, no el usuario. */
    public function store(Request $request, Project $project, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99', 'decimal:0,2'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'invoice_info' => ['nullable', 'string', 'max:2000'],
        ], [
            'amount.required' => 'Escribe el monto.',
            'amount.numeric' => 'El monto debe ser un número.',
            'amount.gt' => 'El monto debe ser mayor a cero.',
            'amount.max' => 'El monto supera el límite máximo permitido.',
            'amount.decimal' => 'Usa máximo 2 decimales.',
            'paid_at.required' => 'Escribe la fecha del pago.',
            'paid_at.date' => 'Escribe una fecha de pago válida.',
            'paid_at.before_or_equal' => 'La fecha no puede ser futura.',
            'invoice_info.max' => 'Los datos de facturación no pueden superar los 2,000 caracteres.',
        ]);

        $payment = $payments->register($project, $request->user(), $data);

        return response()->json([
            'id' => $payment->id,
            'type' => $payment->type,
            'amount' => (string) $payment->amount,
        ], 201);
    }
}
