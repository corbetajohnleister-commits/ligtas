<?php

declare(strict_types=1);

use App\Http\Middleware\EnforceSessionLimits;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdminTwoFactor;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureActiveAccount::class,
            'role' => EnsureRole::class,
            'admin.twofactor' => EnsureAdminTwoFactor::class,
            'session.limits' => EnforceSessionLimits::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
