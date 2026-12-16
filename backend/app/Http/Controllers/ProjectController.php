<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Currency;
use App\Models\Project;
use App\Models\Quote;
use App\Services\AuditLogger;
use App\Services\ExchangeRateService;
use App\Services\ProjectStatusService;
use App\Services\TechnologySuggester;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function __construct(
        private TechnologySuggester $suggester,
        private ProjectStatusService $statuses,
        private ExchangeRateService $rates,
    ) {
    }

    /** Lista con buscador y filtros (RN04 aislamiento, RN08 clasificacion). */
    public function index(Request $request): JsonResponse
    {
        $query = Project::query()
            ->visibleTo($request->user())
            ->search($request->query('q'))
            ->with(['currency:id,code,symbol', 'user:id,name', 'technologies:id,name'])
            ->withExists(['quotes as has_accepted_quote' => fn ($q) => $q->where('status', 'aceptada')]);

        foreach (['country', 'status', 'currency_id'] as $field) {
            if ($value = $request->query($field)) {
                $query->where($field, $value);
            }
        }
        if ($techId = $request->query('technology_id')) {
            $query->whereHas('technologies', fn ($q) => $q->where('technologies.id', $techId));
        }
        if (is_numeric($request->query('estimate_min'))) {
            $query->where('client_estimate', '>=', $request->query('estimate_min'));
        }
        if (is_numeric($request->query('estimate_max'))) {
            $query->where('client_estimate', '<=', $request->query('estimate_max'));
        }

        $sort = in_array($request->query('sort'), ['created_at', 'country', 'client_estimate', 'status'], true)
            ? $request->query('sort')
            : 'created_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $projects = $query->orderBy($sort, $dir)->orderByDesc('id')->paginate(10)->withQueryString();

        return ProjectResource::collection($projects)->response();
    }

    /** RN05: datos obligatorios. RN03: el gestor puede crearlo a nombre del cliente. */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $techIds = $data['technology_ids'];
        unset($data['technology_ids']);

        $project = DB::transaction(function () use ($data, $techIds, $user) {
            $project = Project::create([
                ...$data,
                'user_id' => $user->isGestor() ? $data['user_id'] : $user->id,
                'created_by' => $user->id,
                'status' => ProjectStatus::Solicitado,
            ]);
            $this->syncTechnologies($project, $techIds);

            return $project;
        });

        AuditLogger::log('proyecto.creado', $user->id, $project->id, [
            'tipo' => $project->software_type,
            'pais' => $project->country,
            'creado_por_gestor' => $user->isGestor(),
        ]);

        $project->load(['currency', 'user:id,name', 'technologies'])
            ->loadExists(['quotes as has_accepted_quote' => fn ($q) => $q->where('status', 'aceptada')]);

        return (new ProjectResource($project))->response()->setStatusCode(201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);
        $project->load(['currency', 'user:id,name', 'technologies'])
            ->loadExists(['quotes as has_accepted_quote' => fn ($q) => $q->where('status', 'aceptada')]);

        $comments = DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where('comments.project_id', $project->id)
            ->orderBy('comments.created_at')
            ->get(['comments.id', 'comments.body', 'comments.created_at', 'users.name as author']);

        return response()->json([
            'project' => (new ProjectResource($project))->resolve($request),
            'comments' => $comments,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): JsonResponse
    {
        Gate::authorize('update', $project);

        $user = $request->user();
        $data = $request->validated();
        $techIds = $data['technology_ids'] ?? null;
        unset($data['technology_ids']);

        DB::transaction(function () use ($project, $data, $techIds) {
            $project->update($data);
            if ($techIds !== null) {
                $this->syncTechnologies($project, $techIds);
            }
        });

        $changed = array_values(array_diff(array_keys($project->getChanges()), ['updated_at']));
        if ($techIds !== null) {
            $changed[] = 'technologies';
        }
        AuditLogger::log('proyecto.actualizado', $user->id, $project->id, ['campos' => $changed]);

        // Diagrama: el cliente completa la informacion pedida y el gestor vuelve a revisar.
        if ($project->status === ProjectStatus::RequiereInformacion && $user->id === $project->user_id) {
            $this->statuses->transition($project, ProjectStatus::Solicitado, $user);
        }

        $project->load(['currency', 'user:id,name', 'technologies'])
            ->loadExists(['quotes as has_accepted_quote' => fn ($q) => $q->where('status', 'aceptada')]);

        return (new ProjectResource($project))->response();
    }

    /**
     * RN07: cambio de divisa despues de crear el proyecto; cada cambio queda registrado.
     * RN26: si el cliente ya acepto una cotizacion, la divisa acordada no cambia.
     * Si solo habia una cotizacion vigente, queda reemplazada y el gestor debe volver a cotizar.
     */
    public function changeCurrency(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('changeCurrency', $project);

        $data = $request->validate([
            'currency_id' => ['required', 'integer', 'exists:currencies,id'],
        ], [
            'currency_id.required' => 'Elige una divisa.',
            'currency_id.exists' => 'Esa divisa no existe.',
        ]);

        $newId = (int) $data['currency_id'];
        if ($newId === $project->currency_id) {
            throw ValidationException::withMessages(['currency_id' => ['El proyecto ya usa esa divisa.']]);
        }

        if (Quote::where('project_id', $project->id)->where('status', 'aceptada')->exists()) {
            throw ValidationException::withMessages([
                'currency_id' => ['La cotización ya fue aceptada; la divisa acordada no puede cambiar.'],
            ]);
        }

        $newCurrency = Currency::findOrFail($newId);
        $rate = $this->rates->requireCurrent($newCurrency);   // sin tasa no se puede cotizar en esa divisa
        $oldCode = Currency::find($project->currency_id)?->code;

        $invalidated = DB::transaction(function () use ($project, $newId) {
            $project->update(['currency_id' => $newId]);

            return Quote::where('project_id', $project->id)->where('status', 'vigente')->update(['status' => 'reemplazada']);
        });

        AuditLogger::log('proyecto.divisa_cambiada', $request->user()->id, $project->id, [
            'de' => $oldCode,
            'a' => $newCurrency->code,
            'tasa' => $rate,
            'cotizacion_invalidada' => $invalidated > 0,
        ]);

        $project->load(['currency', 'user:id,name', 'technologies'])
            ->loadExists(['quotes as has_accepted_quote' => fn ($q) => $q->where('status', 'aceptada')]);

        return (new ProjectResource($project))->response();
    }

    /** RN06: marca como sugeridas las tecnologias que el sistema recomienda para el tipo de software. */
    private function syncTechnologies(Project $project, array $ids): void
    {
        $suggested = collect($this->suggester->suggest($project->software_type))->keyBy('id');

        $payload = [];
        foreach (array_unique($ids) as $id) {
            $suggestion = $suggested->get($id);
            $payload[$id] = [
                'is_suggested' => $suggestion !== null,
                'justification' => $suggestion['reason'] ?? null,
            ];
        }

        $project->technologies()->sync($payload);
    }
}
