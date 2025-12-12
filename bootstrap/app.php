<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // 🔹 Global Middleware (every request)
        $middleware->append([
            \App\Http\Middleware\CheckLicenseExpiry::class,
        ]);

        // 🔹 Middleware Aliases
        $middleware->alias([
            'verify.signature' => \App\Http\Middleware\VerifySignature::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
