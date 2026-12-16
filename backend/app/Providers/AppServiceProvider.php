<?php

namespace App\Providers;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Las rutas /api/* siempre responden JSON, aunque el cliente no mande "Accept: application/json"
        // (sin esto, una peticion sin sesion intentaba redirigir a una ruta "login" que no existe: error 500).
        $handler = $this->app->make(ExceptionHandler::class);

        if (method_exists($handler, 'shouldRenderJsonWhen')) {
            $handler->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
        }
    }
}
