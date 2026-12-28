<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the app off public website addresses (ADR-004). The site routes come first and
 * answer every path on {slug}.{sites.domain}, but packages register routes of their own
 * earlier (Fortify's sign-in, for one). In the "web" group, this answers 404 to any of
 * them on a website host, so no session cookie or sign-in form ever appears there.
 */
final class RefuseSiteHosts
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if ($host !== $appHost && str_ends_with($host, '.'.config('sites.domain'))) {
            abort(404);
        }

        return $next($request);
    }
}
