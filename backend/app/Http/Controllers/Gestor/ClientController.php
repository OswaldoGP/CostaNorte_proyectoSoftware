<?php

namespace App\Http\Controllers\Gestor;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        $clients = User::select(['id', 'name', 'email', 'phone', 'created_by', 'created_at'])
            ->whereHas('role', fn ($q) => $q->where('name', 'cliente'))
            ->withCount('projects')
            ->orderBy('name')
            ->get();

        return response()->json($clients);
    }

    /** RN03: el gestor registra al cliente con sus datos de contacto; queda en auditoria. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:25'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ], [
            'name.required' => 'Escribe el nombre del cliente.',
            'phone.required' => 'Escribe el teléfono del cliente.',
            'phone.min' => 'El teléfono debe tener al menos 7 caracteres.',
            'email.required' => 'Escribe el correo del cliente.',
            'email.email' => 'Escribe un correo válido.',
            'email.unique' => 'Ese correo ya está registrado.',
        ]);

        $client = User::create([
            ...$data,
            'password' => null,
            'role_id' => Role::where('name', 'cliente')->value('id'),
            'created_by' => $request->user()->id,
        ]);

        AuditLogger::log('usuario.creado_por_gestor', null, null, [
            'cliente_id' => $client->id,
            'email' => $client->email,
        ]);

        return response()->json($client->load('role')->toApi() + ['created_by' => $client->created_by], 201);
    }
}
