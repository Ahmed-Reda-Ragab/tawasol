<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Middleware;

use App\Modules\Sites\Services\PublicSitePage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses a request whose body is bigger than config("sites.{scope}.max_bytes") with 413,
 * before it is validated or counted (P1-11). Used on the public form and click endpoints:
 * LimitPayload::class.':forms'.
 */
final class LimitPayload
{
    public function __construct(private readonly PublicSitePage $pages) {}

    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $limit = (int) config("sites.{$scope}.max_bytes", 32768);
        $length = $request->headers->get('Content-Length');
        $size = is_numeric($length)
            ? (int) $length
            : max(strlen((string) $request->getContent()), strlen(http_build_query($request->request->all())));

        if ($size > $limit) {
            return $this->pages->refuse($request, 'too_large', 413);
        }

        return $next($request);
    }
}
