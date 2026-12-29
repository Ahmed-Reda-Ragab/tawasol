<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Every other path on a public website's host: a 404. On a published website it is the
 * website's own "page not found", in its theme and default language, with a link home (P4-13);
 * otherwise Tawasol's neutral page, in the visitor's language when no website has the
 * address. It keeps the app's own routes (sign-in, dashboard…) off website addresses (ADR-004).
 */
class PublicSiteFallbackController extends Controller
{
    public function __invoke(Request $request, PublicSites $sites, PublicSitePage $pages, string $site): Response
    {
        $website = $sites->find($site);

        if ($website === null) {
            return $pages->status('not_found', 404, Locale::tryFrom((string) $request->getPreferredLanguage(Locale::codes())) ?? Locale::default());
        }

        if (! $website->isLive() || $website->getAttribute('published_version_number') === null || $sites->contentVersion($website) === null) {
            return $pages->status('not_found', 404, $website->default_locale);
        }

        $languages = $sites->versionFacts($website, (int) $website->getAttribute('published_version_number'))['locales'];
        $locale = $languages[0] ?? $website->default_locale;
        app()->setLocale($locale->value);

        return response($pages->plain($website, $locale, 'missing'), 404)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }
}
