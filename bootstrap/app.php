<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentWorkspace;
use App\Http\Middleware\SetLocale;
use App\Modules\Sites\Http\Middleware\RefuseSiteHosts;
use App\Modules\Sites\Http\Middleware\ServePublicSite;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\HealthCheck;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: function (): void {
            // Public websites on a {site}.{sites.domain} host (P1-10, ADR-004) come first: they answer
            // every path there, so the app's own routes are never served on a website's address.
            if (SiteAddress::usesSubdomains()) {
                Route::domain('{site}.'.config('sites.domain'))
                    ->middleware('site')
                    ->name('sites.')
                    ->group(base_path('routes/sites.php'));
            }

            Route::get('/up', HealthCheck::class);

            // The uptime monitor's deeper check (P4-13): database, cache, queue backlog and disk, behind a token.
            Route::get('/health', HealthController::class)->name('health');

            // For search engines, on the app's own domain: stateless, so they set no cookies.
            Route::get('/robots.txt', RobotsController::class)->name('robots');
            Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

            // Webhooks (Telegram, P1-16): stateless, outside the session and CSRF, each checked by its secret.
            Route::group([], base_path('routes/webhooks.php'));

            Route::middleware('web')->group(base_path('routes/web.php'));

            // Websites at /{site} come last, and never on a reserved name, so the app's pages win.
            if (! SiteAddress::usesSubdomains()) {
                Route::prefix('{site}')
                    ->where(['site' => SiteAddress::pathPattern()])
                    ->middleware('site')
                    ->name('sites.')
                    ->group(base_path('routes/sites.php'));
            }
        },
        commands: __DIR__.'/../routes/console.php',
    )
    ->withEvents(discover: [
        __DIR__.'/../app/Listeners',
        __DIR__.'/../app/Modules/*/Listeners',
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        // On every response, outermost: headers a response already has (public websites' own) are kept.
        $middleware->prepend(SecurityHeaders::class);

        $middleware->web(prepend: [
            RefuseSiteHosts::class,
        ], append: [
            SetLocale::class,
        ]);

        // Public websites are stateless: no session, cookies or CSRF, so pages can be cached (plan §5.9).
        $middleware->group('site', [
            ServePublicSite::class,
            SubstituteBindings::class,
        ]);

        $middleware->preventRequestsDuringMaintenance(except: ['/up']);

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
        // A request that never reached SetLocale (an unknown address, a public website, maintenance)
        // gets its error page in the browser's language; returning null keeps the default rendering.
        $exceptions->render(function (Throwable $exception, Request $request): null {
            if (! $request->hasSession()) {
                app()->setLocale(SetLocale::fromBrowser($request)->value);
            }

            return null;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
