<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * After signing out (P4-13, ASVS 8.2.3): the browser is told to clear what it cached and
 * stored for the app (Clear-Site-Data), so the dashboard's pages cannot be read back from
 * the cache on a shared computer. Cookies are left alone: the session is already ended.
 */
final class LogoutResponse implements LogoutResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $response = $request->wantsJson()
            ? new JsonResponse('', Response::HTTP_NO_CONTENT)
            : redirect(Fortify::redirects('logout', '/'));

        $response->headers->set('Clear-Site-Data', '"cache", "storage"');

        return $response;
    }
}
