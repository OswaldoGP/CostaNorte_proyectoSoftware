<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Vista publica (Visitante, sin sesion). RN29: solo informacion comercial y una previsualizacion.
 * Nunca se expone codigo fuente, costos, estimados, ni datos de contacto o del cliente.
 */
class PublicProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        $query = $this->visible()->with('technologies:id,name');

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(fn ($w) => $w
                ->where('name', 'like', $like)
                ->orWhere('software_type', 'like', $like)
                ->orWhere('country', 'like', $like)
                ->orWhere('public_summary', 'like', $like));
        }

        $page = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(12);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($p) => $this->card($p))->values(),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $project = $this->visible()->with('technologies:id,name')->findOrFail($id);

        return response()->json($this->card($project) + ['preview_url' => $project->preview_url]);
    }

    private function visible()
    {
        return Project::query()
            ->where('is_public', true)
            ->where('status', ProjectStatus::Entregado->value);
    }

    private function card(Project $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'software_type' => $p->software_type,
            'country' => $p->country,
            'summary' => $p->public_summary,
            'technologies' => $p->technologies->pluck('name')->values(),
            'published_at' => $p->published_at,
        ];
    }
}
