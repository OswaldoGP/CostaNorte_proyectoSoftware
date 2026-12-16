<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Resources\QuoteResource;
use App\Models\Currency;
use App\Models\Project;
use App\Models\Quote;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ExchangeRateService;
use App\Services\QuoteCalculator;
use App\Support\CountryCurrency;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Lectura de cotizaciones (cliente y gestor) y respuesta del cliente (RN14, RN15, RN27). */
class QuoteController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);
        $user = $request->user();

        $quotes = Quote::where('project_id', $project->id)
            ->with(['currency', 'extras', 'creator:id,name'])
            ->orderByDesc('version')
            ->get();

        $current = $quotes->first(fn ($q) => in_array($q->status, ['vigente', 'aceptada'], true));
        $hasAccepted = $quotes->contains('status', 'aceptada');
        $assisted = $user->isGestor() ? $this->isAssisted($project) : false;

        return response()->json([
            'quotes' => QuoteResource::collection($quotes)->resolve($request),
            'current_id' => $current?->id,
            'can_respond' => $current !== null
                && $current->status === 'vigente'
                && $project->status === ProjectStatus::Cotizado
                && ($user->id === $project->user_id || $assisted),
            'responding_for_client' => $assisted,
            'can_quote' => $user->isGestor()
                && ($project->status === ProjectStatus::Solicitado
                    || ($project->status === ProjectStatus::Cotizado && ! $hasAccepted)),
            'can_close' => $user->isGestor()
                && $project->status === ProjectStatus::Cotizado
                && ! $hasAccepted
                && $quotes->first()?->status === 'rechazada',
        ]);
    }

    public function accept(Request $request, Project $project, Quote $quote): JsonResponse
    {
        $onBehalf = $this->guardResponse($request, $project, $quote);

        $quote->update(['status' => 'aceptada', 'accepted_at' => now()]);

        AuditLogger::log($onBehalf ? 'cotizacion.aceptada_por_gestor' : 'cotizacion.aceptada', $request->user()->id, $project->id, [
            'version' => $quote->version,
            'total' => (string) $quote->total,
        ]);

        return response()->json(['message' => 'Cotización aceptada.']);
    }

    /** RN14: el cliente puede rechazar; el gestor re-cotiza o cierra el proyecto. */
    public function reject(Request $request, Project $project, Quote $quote): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:1000']]);
        $onBehalf = $this->guardResponse($request, $project, $quote);

        $quote->update(['status' => 'rechazada']);

        AuditLogger::log($onBehalf ? 'cotizacion.rechazada_por_gestor' : 'cotizacion.rechazada', $request->user()->id, $project->id, [
            'version' => $quote->version,
            'motivo' => $data['reason'] ?? null,
        ]);

        return response()->json(['message' => 'Cotización rechazada.']);
    }

    /**
     * RN27: precios desglosados en la divisa del pais elegido.
     * Si es otra divisa distinta a la de la cotizacion, se usa la tasa actual (solo referencia).
     */
    public function prices(Request $request, Project $project, QuoteCalculator $calculator, ExchangeRateService $rates): JsonResponse
    {
        Gate::authorize('view', $project);
        $data = $request->validate(['country' => ['required', 'string', 'max:80']]);

        $quote = Quote::where('project_id', $project->id)
            ->whereIn('status', ['vigente', 'aceptada'])
            ->with(['extras', 'currency'])
            ->orderByDesc('version')
            ->first();

        if (! $quote) {
            throw ValidationException::withMessages(['country' => ['Aún no hay una cotización vigente para mostrar precios.']]);
        }

        $code = CountryCurrency::MAP[$data['country']] ?? null;

        if ($code === null || $code === $quote->currency->code) {
            $currency = $quote->currency;
            $rate = (string) $quote->exchange_rate;
            $isReference = false;
        } else {
            $currency = Currency::where('code', $code)->first();
            if (! $currency) {
                throw ValidationException::withMessages(['country' => ["La divisa {$code} no está disponible."]]);
            }
            $rate = $rates->requireCurrent($currency, 'country');
            $isReference = true;
        }

        $percents = $quote->extras->where('origin', 'cotizacion')->pluck('percent')->all();
        $calc = $calculator->calculate($quote->base_price, $percents, $rate);
        unset($calc['extra_amounts']);

        return response()->json($calc + [
            'country' => $data['country'],
            'currency' => ['code' => $currency->code, 'symbol' => $currency->symbol],
            'is_reference' => $isReference,
        ]);
    }

    /** @return bool true si el gestor responde a nombre del cliente */
    private function guardResponse(Request $request, Project $project, Quote $quote): bool
    {
        abort_unless($quote->project_id === $project->id, 404);
        Gate::authorize('view', $project);

        $user = $request->user();
        if (! $this->canRespond($user, $project)) {
            abort(403, 'Solo el cliente puede responder la cotización.');
        }

        if ($quote->status !== 'vigente' || $project->status !== ProjectStatus::Cotizado) {
            throw ValidationException::withMessages(['quote' => ['Esta cotización ya no está vigente.']]);
        }

        return $user->id !== $project->user_id;
    }

    /** El dueño responde; el gestor solo por clientes de registro asistido (sin cuenta con contrasena). */
    private function canRespond(User $user, Project $project): bool
    {
        return $user->id === $project->user_id
            || ($user->isGestor() && $this->isAssisted($project));
    }

    private function isAssisted(Project $project): bool
    {
        return DB::table('users')->where('id', $project->user_id)->whereNull('password')->exists();
    }
}
