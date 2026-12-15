<?php

use App\Services\JuegoException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Env;

// Con PHP en hilos (Apache de XAMPP en Windows), putenv() es compartido entre peticiones simultáneas
// y algunas se quedaban sin las variables del .env ("No application encryption key").
// Sin putenv, cada petición guarda sus variables solo en $_ENV/$_SERVER.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Son reglas del juego (ya respondiste, pregunta cerrada...), no fallas: no van al log.
        $exceptions->dontReport(JuegoException::class);
    })->create();
