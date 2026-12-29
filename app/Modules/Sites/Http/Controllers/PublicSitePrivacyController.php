<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A published website's privacy notice (P4-11), at /privacy (its default language) or
 * /privacy/{locale}: every form's consent line links here. It names the owner from their
 * profile, says how to reach them, and explains Tawasol's role as their processor, in the
 * website's theme. Stateless and cacheable like the page; the same refusals as the page.
 */
class PublicSitePrivacyController extends Controller
{
    public function show(Request $request, PublicSites $sites, PublicSitePage $pages, string $site, ?string $locale = null): Response
    {
        $website = $sites->find($site);

        if ($website === null) {
            return $pages->status('not_found', 404, Locale::tryFrom((string) $request->getPreferredLanguage(Locale::codes())) ?? Locale::default());
        }

        if ($website->status === WebsiteStatus::Suspended) {
            return $pages->status('unavailable', 410, $website->default_locale);
        }

        $number = $website->getAttribute('published_version_number');

        if (! $website->isLive() || $number === null || $sites->contentVersion($website) === null) {
            return $pages->status('not_published', 404, $website->default_locale);
        }

        $languages = $sites->versionFacts($website, (int) $number)['locales'];
        $requested = $locale === null ? ($languages[0] ?? $website->default_locale) : Locale::tryFrom($locale);

        if ($requested === null || ! in_array($requested, $languages, true)) {
            return $pages->status('not_found', 404, $languages[0] ?? $website->default_locale);
        }

        app()->setLocale($requested->value);
        $html = $pages->plain($website, $requested, 'privacy');

        $response = response($html)->header('Content-Type', 'text/html; charset=UTF-8')->header('X-Robots-Tag', 'noindex');
        $response->setCache(['public' => true, 'max_age' => 60, 'etag' => hash('xxh128', $html)]);
        $response->isNotModified($request);

        return $response;
    }
}
