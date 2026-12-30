<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Asks a signed-in user to agree to the terms again when their version changed (Q16): once
 * per version, on the next dashboard page they open. Drafts are never enforced: it starts
 * when the texts are reviewed (config legal.reviewed).
 *
 * Only page loads are stopped. A form or background save in flight goes through, so nobody
 * loses what they typed. The routes that let someone who disagrees take their data and leave
 * opt out with withoutMiddleware() in routes/web.php.
 */
class EnsureTermsAccepted
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->isMethod('GET') || $request->expectsJson() || $user->hasAcceptedCurrentTerms()) {
            return $next($request);
        }

        return redirect()->guest(route('terms.acceptance.edit'));
    }
}
