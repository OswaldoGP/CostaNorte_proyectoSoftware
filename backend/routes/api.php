<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DevelopmentController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\PaymentController as ClientPaymentController;
use App\Http\Controllers\Gestor\AuditLogController;
use App\Http\Controllers\Gestor\ClientController;
use App\Http\Controllers\Gestor\DatabaseController;
use App\Http\Controllers\Gestor\DevelopmentController as GestorDevelopmentController;
use App\Http\Controllers\Gestor\ExchangeRateController;
use App\Http\Controllers\Gestor\PaymentController;
use App\Http\Controllers\Gestor\ProjectStatusController;
use App\Http\Controllers\Gestor\ProjectSummaryController;
use App\Http\Controllers\Gestor\QuoteController as GestorQuoteController;
use App\Http\Controllers\Gestor\ReportController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\PublicProjectController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\TechnologyController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// Visitante (sin sesion)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

// Vista publica (RN28/RN29): solo proyectos entregados y publicados por su cliente
Route::prefix('public')->middleware('throttle:60,1')->group(function () {
    Route::get('/projects', [PublicProjectController::class, 'index']);
    Route::get('/projects/{id}', [PublicProjectController::class, 'show'])->whereNumber('id');
});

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

    // Cotizaciones y finanzas
    Route::get('/projects/{project}/quotes', [QuoteController::class, 'index']);
    Route::post('/projects/{project}/quotes/{quote}/accept', [QuoteController::class, 'accept']);
    Route::post('/projects/{project}/quotes/{quote}/reject', [QuoteController::class, 'reject']);
    Route::get('/projects/{project}/prices', [QuoteController::class, 'prices']);
    Route::get('/projects/{project}/finances', [FinanceController::class, 'show']);
    Route::post('/projects/{project}/payments', [ClientPaymentController::class, 'store']);

    // Desarrollo, comentarios y publicacion
    Route::get('/projects/{project}/development', [DevelopmentController::class, 'show']);
    Route::post('/projects/{project}/comments', [CommentController::class, 'store']);
    Route::post('/projects/{project}/publish', [PublicationController::class, 'publish']);
    Route::post('/projects/{project}/unpublish', [PublicationController::class, 'unpublish']);

    // Solo gestor (RN01, RN32)
    Route::middleware(EnsureRole::class . ':gestor')->prefix('gestor')->group(function () {
        Route::get('/clients', [ClientController::class, 'index']);
        Route::post('/clients', [ClientController::class, 'store']);

        Route::get('/projects/summary', [ProjectSummaryController::class, 'index']);
        Route::post('/projects/{project}/status', [ProjectStatusController::class, 'store']);

        Route::post('/projects/{project}/quotes/preview', [GestorQuoteController::class, 'preview']);
        Route::post('/projects/{project}/quotes', [GestorQuoteController::class, 'store']);
        Route::post('/projects/{project}/close-rejected', [GestorQuoteController::class, 'closeRejected']);
        Route::post('/projects/{project}/payments', [PaymentController::class, 'store']);

        Route::post('/projects/{project}/stages', [GestorDevelopmentController::class, 'storeStages']);
        Route::patch('/projects/{project}/stages/{stage}', [GestorDevelopmentController::class, 'updateStage']);
        Route::post('/projects/{project}/extras', [GestorDevelopmentController::class, 'storeExtra']);
        Route::post('/projects/{project}/quality-review', [GestorDevelopmentController::class, 'qualityReview']);
        Route::post('/projects/{project}/deliver', [GestorDevelopmentController::class, 'deliver']);
        Route::post('/projects/{project}/reject-delivery', [GestorDevelopmentController::class, 'rejectDelivery']);
        Route::patch('/projects/{project}/preview', [GestorDevelopmentController::class, 'setPreview']);

        Route::get('/exchange-rates', [ExchangeRateController::class, 'index']);
        Route::post('/exchange-rates', [ExchangeRateController::class, 'store']);

        // Auditoria y reportes (RN30-RN32)
        Route::get('/audit-logs', [AuditLogController::class, 'index']);
        Route::post('/audit-logs/corrections', [AuditLogController::class, 'correct']);
        Route::get('/reports', [ReportController::class, 'index']);
        Route::post('/reports/generate', [ReportController::class, 'generate']);
        Route::get('/reports/{id}', [ReportController::class, 'show'])->whereNumber('id');

        // Base de datos: exportar e importar respaldos
        Route::get('/database/summary', [DatabaseController::class, 'summary']);
        Route::get('/database/export', [DatabaseController::class, 'export']);
        Route::post('/database/import', [DatabaseController::class, 'import']);
    });
});
