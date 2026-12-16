<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Pagos (anticipo y pago final) realizados por el cliente (o el gestor solo en clientes asistidos). */
class PaymentController extends Controller
{
    public function store(Request $request, Project $project, PaymentService $payments): JsonResponse
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $isOwner = $user->id === $project->user_id;
        $isAssisted = $user->isGestor()
            && DB::table('users')->where('id', $project->user_id)->whereNull('password')->exists();

        if (! $isOwner && ! $isAssisted) {
            abort(403, 'Solo el cliente dueño del proyecto puede realizar los pagos.');
        }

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

        $payment = $payments->register($project, $user, $data);

        return response()->json([
            'id' => $payment->id,
            'type' => $payment->type,
            'amount' => (string) $payment->amount,
        ], 201);
    }
}
