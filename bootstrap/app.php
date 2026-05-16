<?php

use App\Http\Middleware\EnsureGestorRole;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTeamSwitch;
use App\Http\Middleware\EnsureTwoFactorActive;
use App\Http\Middleware\RejectBlockedGestor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            // Constitution Principle II — role/capability gates.
            'super_admin' => EnsureSuperAdmin::class,
            'gestor' => EnsureGestorRole::class,
            'reject_blocked_gestor' => RejectBlockedGestor::class,
            // Principle I — multi-tenant scope.
            'team_switch' => EnsureTeamSwitch::class,
            // FR-005 — wallet-affecting actions require 2FA (T199 closes G4).
            '2fa' => EnsureTwoFactorActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
