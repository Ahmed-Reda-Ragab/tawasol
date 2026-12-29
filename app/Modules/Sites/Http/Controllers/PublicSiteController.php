<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Services\FormResults;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Sites\Services\PublicSites;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A published website at {slug}.{sites.domain} (P1-10, plan §5.9): "/" in its default
 * language, "/{locale}" in its other one ("/{default}" moves to "/"). Stateless and
 * public: cached by browsers for a minute, with an ETag, and by the server per
 * version and content version (PublicSitePage).
 *
 * Not the website: an unknown address or language is a 404, a website that is not
 * published a branded 404, and a suspended one 410 Gone, so search engines drop it
 * (plan §13: a neutral "unavailable" page). All of them are localized and noindex.
 *
 * Every form gets a fresh signed token in each response (FormTokens::stamp); the ETag is
 * taken before, so it still matches while the page is unchanged. After a form sent
 * without JavaScript, ?form_result={key} draws the page once with its outcome, uncached
 * and never stored by the browser (FormResults).
 *
 * Each view of the page (a 200 or a 304, never the form-result draw) is counted for site
 * analytics (P3-11) here, per request, because the page itself comes from a cache.
 */
class PublicSiteController extends Controller
{
    /**
     * The key of the one page a website has today, as site analytics count it.
     */
    private const string PAGE_KEY = 'home';

    public function show(Request $request, PublicSites $sites, PublicSitePage $pages, FormTokens $tokens, FormResults $results, SiteVisits $visits, string $site, ?string $locale = null): Response|RedirectResponse
    {
        $website = $sites->find($site);
        $preferred = Locale::tryFrom((string) $request->getPreferredLanguage(Locale::codes())) ?? Locale::default();

        if ($website === null) {
            return $pages->status('not_found', 404, $preferred);
        }

        $siteLocale = in_array(Locale::tryFrom((string) $locale), $website->languages(), true) ? Locale::from((string) $locale) : $website->default_locale;

        if ($website->status === WebsiteStatus::Suspended) {
            return $pages->status('unavailable', 410, $siteLocale);
        }

        $number = $website->getAttribute('published_version_number');
        $contentVersion = $sites->contentVersion($website);

        if ($contentVersion === null) {
            return $pages->status('not_found', 404, $siteLocale);
        }

        if (! $website->isLive() || $number === null) {
            return $pages->status('not_published', 404, $siteLocale);
        }

        $facts = $sites->versionFacts($website, (int) $number);
        $default = $facts['locales'][0] ?? $website->default_locale;
        $requested = $locale === null ? $default : Locale::tryFrom($locale);

        if ($requested === null || ! in_array($requested, $facts['locales'], true)) {
            return $pages->status('not_found', 404, $default);
        }

        if ($locale !== null && $requested === $default) {
            return redirect()->to(SiteAddress::url($website->slug), 301);
        }

        app()->setLocale($requested->value);
        $result = $results->pull($request->query(FormResults::QUERY), $website->id);

        if ($result !== null) {
            return response($tokens->stamp($pages->htmlWithResult($website, $requested, $result, $request), $website->id, ready: true))
                ->header('Content-Type', 'text/html; charset=UTF-8')
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Robots-Tag', 'noindex');
        }

        $visits->record($request, $website->workspace_id, $website->id, self::PAGE_KEY, $requested);
        $html = $pages->html($website, (int) $number, $requested, $contentVersion, $request);

        $response = response($tokens->stamp($html, $website->id))->header('Content-Type', 'text/html; charset=UTF-8');
        $response->setCache(['public' => true, 'max_age' => 60, 'etag' => hash('xxh128', $html)]);

        if (! $facts['index']) {
            $response->header('X-Robots-Tag', 'noindex');
        }

        $response->isNotModified($request);

        return $response;
    }
}
