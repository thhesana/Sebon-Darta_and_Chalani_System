<?php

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
        // Strict no-CDN policy: browsers may only load assets from this server.
        $middleware->append(\App\Http\Middleware\BlockExternalAssets::class);

        $middleware->alias([
            'superadmin' => \App\Http\Middleware\EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never keep typed passwords in the session when a form fails validation
        // (profile Change Password and the forced change-password page use these names).
        $exceptions->dontFlash(['old_password', 'new_password', 'confirm_password']);
    })->create();
