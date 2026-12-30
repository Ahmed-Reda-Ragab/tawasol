<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Content\Contracts\HelpPages;
use App\Modules\Directory\Contracts\DirectoryPages;
use App\Modules\Sites\Contracts\LiveWebsites;
use App\Modules\Sites\DTOs\LiveWebsite;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Response;

/**
 * sitemap.xml of the app's own domain: Tawasol's pages, the directory pages with enough
 * professionals, and every live website its owner lets search engines index, in each of its
 * languages. On subdomains (config sites.address) each website has a sitemap on its own host,
 * so they are left out here. Built at most every few minutes.
 */
class SitemapController extends Controller
{
    /** A sitemap file may hold 50,000 addresses; a website has up to two. */
    private const int MAX_WEBSITES = 20000;

    private const int TTL = 600;

    public function __invoke(Repository $cache, HelpPages $help, DirectoryPages $directory, LiveWebsites $websites): Response
    {
        $xml = $cache->remember('sitemap', self::TTL, function () use ($help, $directory, $websites): string {
            $pages = [route('home'), route('pricing'), ...$help->urls()];

            foreach ($directory->indexable() as $page) {
                $pages[] = $page->url;
            }

            return view('sitemap', [
                'pages' => $pages,
                'websites' => config('sites.address') === 'subdomain' ? [] : array_map(static fn (LiveWebsite $website): array => [
                    'urls' => $website->urls,
                    'lastModified' => $website->publishedAt?->toAtomString(),
                ], $websites->indexable(self::MAX_WEBSITES)),
            ])->render();
        });

        return response($xml)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=300');
    }
}
