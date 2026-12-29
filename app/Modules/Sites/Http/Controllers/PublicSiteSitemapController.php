<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Services\PublicSites;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Http\Response;

/**
 * sitemap.xml of a live public website that may be indexed (P1-10, plan §5.10): its page
 * in every language, each with its hreflang alternates and the date of the version
 * online. 404 for every other address.
 */
class PublicSiteSitemapController extends Controller
{
    public function __invoke(PublicSites $sites, string $site): Response
    {
        $website = $sites->find($site);
        $number = $website?->getAttribute('published_version_number');

        abort_if($website === null || ! $website->isLive() || $number === null || $sites->contentVersion($website) === null, 404);

        $facts = $sites->versionFacts($website, (int) $number);

        abort_unless($facts['index'], 404);

        $default = $facts['locales'][0] ?? $website->default_locale;
        $urls = [];

        foreach ($facts['locales'] as $locale) {
            $urls[$locale->value] = SiteAddress::url($website->slug, $locale, $default);
        }

        return response()
            ->view('sites.sitemap', [
                'urls' => $urls,
                'lastModified' => $website->published_at?->toAtomString(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }
}
