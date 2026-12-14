<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\Gestor\ClientController;
use App\Http\Controllers\Gestor\ExchangeRateController;
use App\Http\Controllers\Gestor\PaymentController;
use App\Http\Controllers\Gestor\ProjectStatusController;
use App\Http\Controllers\Gestor\ProjectSummaryController;
use App\Http\Controllers\Gestor\QuoteController as GestorQuoteController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\TechnologyController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Visitante (sin sesion)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// Con sesion (cliente o gestor)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/catalogs', [CatalogController::class, 'index']);
    Route::get('/technologies/suggest', [TechnologyController::class, 'suggest']);

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::patch('/projects/{project}/currency', [ProjectController::class, 'changeCurrency']);

    // Cotizaciones y finanzas (cliente: solo lectura y respuesta; RN22)
    Route::get('/projects/{project}/quotes', [QuoteController::class, 'index']);
    Route::post('/projects/{project}/quotes/{quote}/accept', [QuoteController::class, 'accept']);
    Route::post('/projects/{project}/quotes/{quote}/reject', [QuoteController::class, 'reject']);
    Route::get('/projects/{project}/prices', [QuoteController::class, 'prices']);
    Route::get('/projects/{project}/finances', [FinanceController::class, 'show']);

    // Solo gestor (RN01)
    Route::middleware(EnsureRole::class . ':gestor')->prefix('gestor')->group(function () {
        Route::get('/clients', [ClientController::class, 'index']);
        Route::post('/clients', [ClientController::class, 'store']);

        Route::get('/projects/summary', [ProjectSummaryController::class, 'index']);
        Route::post('/projects/{project}/status', [ProjectStatusController::class, 'store']);

        Route::post('/projects/{project}/quotes/preview', [GestorQuoteController::class, 'preview']);
        Route::post('/projects/{project}/quotes', [GestorQuoteController::class, 'store']);
        Route::post('/projects/{project}/close-rejected', [GestorQuoteController::class, 'closeRejected']);
        Route::post('/projects/{project}/payments', [PaymentController::class, 'store']);

        Route::get('/exchange-rates', [ExchangeRateController::class, 'index']);
        Route::post('/exchange-rates', [ExchangeRateController::class, 'store']);
    });
});
