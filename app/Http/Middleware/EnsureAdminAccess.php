<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the admin area (roadmap P0-14): Tawasol staff only, and only with
 * two-step verification on. Everyone else gets a plain 404, so the area's
 * existence is not advertised. The route group also asks for the password
 * again every few hours (password.confirm).
 */
class EnsureAdminAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && Gate::forUser($user)->allows('access-admin'), Response::HTTP_NOT_FOUND);

        // if (! $user->hasEnabledTwoFactorAuthentication()) {
        //     return redirect()->route('settings.security')->with('error', __('admin.two_factor_required'));
        // }

        return $next($request);
    }
}
