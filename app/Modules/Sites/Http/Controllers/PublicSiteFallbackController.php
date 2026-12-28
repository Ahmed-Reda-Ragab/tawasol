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
 * Every other path on a public website's host: a 404 in the website's default language,
 * or the visitor's when no website has the address. It keeps the app's own routes
 * (sign-in, dashboard…) off website addresses (ADR-004).
 */
class PublicSiteFallbackController extends Controller
{
    public function __invoke(Request $request, PublicSites $sites, PublicSitePage $pages, string $site): Response
    {
        $website = $sites->find($site);
        $locale = $website !== null
            ? $website->default_locale
            : Locale::tryFrom((string) $request->getPreferredLanguage(Locale::codes())) ?? Locale::default();

        return $pages->status('not_found', 404, $locale);
    }
}
