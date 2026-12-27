<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\SetCurrentWorkspace;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents(discover: [
        __DIR__.'/../app/Listeners',
        __DIR__.'/../app/Modules/*/Listeners',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'workspace' => SetCurrentWorkspace::class,
            'admin' => EnsureAdminAccess::class,
        ]);

        // Right after the session, so pages that stop a request early (429…) are localized too.
        $middleware->appendToPriorityList(
            after: StartSession::class,
            append: SetLocale::class,
        );

        // After auth, before route model binding: bound models are workspace-scoped.
        $middleware->appendToPriorityList(
            after: AuthenticatesRequests::class,
            append: SetCurrentWorkspace::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
