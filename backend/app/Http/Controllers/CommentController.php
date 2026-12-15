<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        Gate::authorize('view', $project);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ], [
            'body.required' => 'Escribe un mensaje.',
            'body.min' => 'El mensaje es muy corto.',
            'body.max' => 'El mensaje es muy largo (máximo 2000 caracteres).',
        ]);

        $now = now();
        $id = DB::table('comments')->insertGetId([
            'project_id' => $project->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        AuditLogger::log('comentario.creado', $request->user()->id, $project->id, ['comentario_id' => $id]);

        return response()->json([
            'id' => $id,
            'body' => $data['body'],
            'author' => $request->user()->name,
            'created_at' => $now,
        ], 201);
    }
}
