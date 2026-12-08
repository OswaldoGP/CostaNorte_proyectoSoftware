<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            ...$request->safe()->only(['name', 'phone', 'email', 'password']),
            'role_id' => Role::where('name', 'cliente')->value('id'), // RN01
        ])->load('role');

        AuditLogger::log('usuario.registrado', $user->id, null, ['email' => $user->email]);

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => $user->toApi(),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Escribe tu correo.',
            'email.email' => 'Escribe un correo válido.',
            'password.required' => 'Escribe tu contraseña.',
        ]);

        $user = User::with('role')->where('email', $data['email'])->first();

        // Los usuarios creados por el gestor (RN03) no tienen contrasena y no pueden entrar.
        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Correo o contraseña incorrectos.']]);
        }

        AuditLogger::log('usuario.inicio_sesion', $user->id);

        return response()->json([
            'token' => $user->createToken('spa')->plainTextToken,
            'user' => $user->toApi(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->load('role')->toApi());
    }

    public function logout(Request $request): JsonResponse
    {
        AuditLogger::log('usuario.cierre_sesion');
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }
}
