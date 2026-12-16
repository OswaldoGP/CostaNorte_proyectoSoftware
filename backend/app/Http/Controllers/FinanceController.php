<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\FinanceService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** RN20: consulta de costos y pagos. El cliente realiza anticipo y pago final. */
class FinanceController extends Controller
{
    public function show(Request $request, Project $project, FinanceService $finance, PaymentService $payments): JsonResponse
    {
        Gate::authorize('view', $project);

        $user = $request->user();
        $isOwner = $user->id === $project->user_id;
        $isAssisted = $user->isGestor()
            && DB::table('users')->where('id', $project->user_id)->whereNull('password')->exists();
        $canPay = $isOwner || $isAssisted;
        $pendingType = $payments->nextPaymentType($project);

        return response()->json($finance->overview($project) + [
            'payment_type' => $canPay ? $pendingType : null,
            'pending_payment_type' => $pendingType,
            'can_pay' => $canPay,
            'paying_for_client' => $isAssisted,
        ]);
    }
}
