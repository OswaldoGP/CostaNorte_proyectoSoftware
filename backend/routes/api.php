<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Gestor\ClientController;
use App\Http\Controllers\ProjectController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Visitante (sin sesion)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// Con sesion (cliente o gestor)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    // Solo gestor (RN01)
    Route::middleware(EnsureRole::class . ':gestor')->prefix('gestor')->group(function () {
        Route::get('/clients', [ClientController::class, 'index']);
        Route::post('/clients', [ClientController::class, 'store']);
    });
});
