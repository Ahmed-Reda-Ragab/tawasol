<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Middleware;

use App\Modules\Sites\Services\PublicSitePage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses a request whose body is bigger than config("sites.{scope}.max_bytes") with 413,
 * before it is validated or counted (P1-11). Used on the public form and click endpoints:
 * LimitPayload::class.':forms'.
 *
 * A scope with max_upload_bytes takes files (S27): a multipart body may be that big, while
 * its text still has to fit in max_bytes.
 */
final class LimitPayload
{
    public function __construct(private readonly PublicSitePage $pages) {}

    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $limit = (int) config("sites.{$scope}.max_bytes", 32768);
        $length = $request->headers->get('Content-Length');
        $uploadLimit = config("sites.{$scope}.max_upload_bytes");

        if ($uploadLimit !== null && str_starts_with(strtolower((string) $request->headers->get('Content-Type')), 'multipart/form-data')) {
            $text = strlen(http_build_query($request->request->all()));

            return $text > $limit || (int) $length > (int) $uploadLimit || $this->fileBytes($request) > (int) $uploadLimit
                ? $this->pages->refuse($request, 'too_large', 413)
                : $next($request);
        }

        $size = is_numeric($length)
            ? (int) $length
            : max(strlen((string) $request->getContent()), strlen(http_build_query($request->request->all())));

        if ($size > $limit) {
            return $this->pages->refuse($request, 'too_large', 413);
        }

        return $next($request);
    }

    private function fileBytes(Request $request): int
    {
        return (int) collect($request->allFiles())
            ->flatten()
            ->sum(static fn (mixed $file): int => $file instanceof UploadedFile ? (int) $file->getSize() : 0);
    }
}
