<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tawasol's own public pages (home, pricing, help, legal) accept ?lang=ar|en, so a link from
 * a public website or an email opens them in that language. Like the language switcher, the
 * choice is kept in the session; the request is then sent to the same address without ?lang,
 * so the page has one URL per language choice and a reload does not repeat it. A signed-in
 * user's own dashboard language still wins (SetLocale).
 */
final class UseLanguageFromQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locale::tryFrom((string) $request->query('lang'));

        if ($locale === null || ! $request->isMethod('GET') || ! $request->hasSession()) {
            return $next($request);
        }

        $request->session()->put(SetLocale::SESSION_KEY, $locale->value);

        return redirect()->to($request->fullUrlWithoutQuery(['lang']));
    }
}
