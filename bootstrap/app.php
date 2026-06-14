<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Console\Commands\FcmPruneInvalidCommand;
use App\Console\Commands\FcmTestSend;
use App\Console\Commands\FcmTokensCommand;
use App\Console\Commands\SendBusDelayedNotifications;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        FcmPruneInvalidCommand::class,
        FcmTestSend::class,
        FcmTokensCommand::class,
        SendBusDelayedNotifications::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'privacy.terms' => \App\Http\Middleware\EnsurePrivacyTermsAccepted::class,
            'auth.nocache' => \App\Http\Middleware\PreventAuthenticatedPageCache::class,
            'mobile.active' => \App\Http\Middleware\EnsureMobileUserIsActive::class,
            'mobile.privacy' => \App\Http\Middleware\EnsureMobilePrivacyTermsAccepted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
