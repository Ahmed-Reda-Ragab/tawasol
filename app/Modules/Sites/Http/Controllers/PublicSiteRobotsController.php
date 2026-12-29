<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Services\PublicSites;
use Illuminate\Http\Response;

/**
 * robots.txt of a public website (P1-10, plan §5.10). A live website that may be indexed
 * allows everything and names its sitemap. One whose owner turned indexing off still
 * allows crawling, so search engines can read the noindex on its pages and drop them.
 * Any other address (unknown, not published, suspended) disallows everything.
 */
class PublicSiteRobotsController extends Controller
{
    public function __invoke(PublicSites $sites, string $site): Response
    {
        $website = $sites->find($site);
        $number = $website?->getAttribute('published_version_number');
        $lines = ['User-agent: *'];

        if ($website !== null && $website->isLive() && $number !== null && $sites->contentVersion($website) !== null) {
            $lines[] = 'Disallow:';

            if ($sites->versionFacts($website, (int) $number)['index']) {
                $lines[] = '';
                $lines[] = 'Sitemap: '.route('sites.sitemap', ['site' => $website->slug]);
            }
        } else {
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }
}
