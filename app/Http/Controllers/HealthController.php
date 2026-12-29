<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Operations\HealthChecks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /health for the uptime monitor (P4-13, config/health.php). Outside the web group: no
 * session, cookie or rate limiter, so it still answers when the database or cache that
 * those need is down. Off (404) until HEALTH_TOKEN is set, 403 without the right token.
 */
final class HealthController extends Controller
{
    public function __invoke(Request $request, HealthChecks $checks): JsonResponse
    {
        $token = (string) config('health.token');

        abort_if($token === '', 404);

        $query = $request->query('token');
        $given = $request->bearerToken() ?? (is_string($query) ? $query : '');

        abort_unless(hash_equals($token, $given), 403);

        $result = $checks->run();

        return response()
            ->json(['status' => $result['healthy'] ? 'ok' : 'failing', 'checks' => $result['checks']], $result['healthy'] ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}
