<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\FinanceService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** RN20/RN22: el cliente consulta costos y pagos, pero no los edita. */
class FinanceController extends Controller
{
    public function show(Request $request, Project $project, FinanceService $finance, PaymentService $payments): JsonResponse
    {
        Gate::authorize('view', $project);

        return response()->json($finance->overview($project) + [
            'payment_type' => $request->user()->isGestor() ? $payments->nextPaymentType($project) : null,
        ]);
    }
}
