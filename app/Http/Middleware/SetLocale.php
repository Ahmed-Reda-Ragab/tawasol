<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the dashboard language for the request (ADR-001).
 *
 * Order: the signed-in user's preference, then the language picked in the
 * switcher (session), then the browser's Accept-Language, then the default.
 */
class SetLocale
{
    public const string SESSION_KEY = 'locale';

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolve($request)->value);

        return $next($request);
    }

    private function resolve(Request $request): Locale
    {
        $user = $request->user();

        if ($user instanceof HasLocalePreference) {
            $preferred = Locale::tryFrom((string) $user->preferredLocale());

            if ($preferred !== null) {
                return $preferred;
            }
        }

        if ($request->hasSession()) {
            $chosen = Locale::tryFrom((string) $request->session()->get(self::SESSION_KEY));

            if ($chosen !== null) {
                return $chosen;
            }
        }

        return self::fromBrowser($request);
    }

    /**
     * The browser's preferred language (Accept-Language) among the supported ones, or the default.
     */
    public static function fromBrowser(Request $request): Locale
    {
        return Locale::tryFrom((string) $request->getPreferredLanguage(Locale::codes())) ?? Locale::default();
    }
}
