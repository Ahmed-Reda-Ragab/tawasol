<?php

declare(strict_types=1);

namespace App\Modules\Sites\Contracts;

use App\Modules\Sites\DTOs\LiveWebsite;

/**
 * Websites visitors can open now, across workspaces, for Tawasol's own public pages (the
 * directory and the sitemap). Live means published, not suspended or deleted, in a workspace
 * that is not being deleted: exactly what the public website itself checks. It only ever
 * tells what a visitor could see anyway.
 */
interface LiveWebsites
{
    /**
     * The ids among these whose website is live, in the order given.
     *
     * @param  list<string>  $websiteIds
     * @return list<string>
     */
    public function liveAmong(array $websiteIds): array;

    /**
     * The live websites among these ids.
     *
     * @param  list<string>  $websiteIds
     * @return array<string, LiveWebsite> by website id
     */
    public function get(array $websiteIds): array;

    /**
     * Live websites whose owner lets search engines index them, the latest published first.
     *
     * @return list<LiveWebsite>
     */
    public function indexable(int $limit): array;
}
