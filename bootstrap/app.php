<?php

use App\Http\Middleware\SetEcoleContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Enregistrer le middleware de contexte école comme alias
        $middleware->alias([
            'ecole.context' => SetEcoleContext::class,
        ]);

        // NB : SetEcoleContext n'est PAS appliqué globalement ici.
        // Il doit tourner APRÈS l'authentification de session (StartSession),
        // il est donc placé dans le tunnel authMiddleware du panel Filament
        // (voir app/Providers/Filament/AdminPanelProvider.php).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
