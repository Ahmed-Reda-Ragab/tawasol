<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Contracts;

use App\Enums\Locale;
use App\Modules\Analytics\DTOs\VisitCounts;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Site analytics v0 (P3-11, plan §16): daily visits to published websites, counted on the
 * server without cookies, and read back for the owner's dashboard.
 *
 * Days are UTC days. A visit is one counted page view; a unique visitor is counted once a
 * day per website, from a salted hash of the IP address and user agent that only lives in
 * the cache until the day ends (the salt changes every day, so days cannot be linked).
 */
interface SiteVisits
{
    /**
     * Counts one view of a public page, unless it comes from a bot, a link preview, a
     * prefetch, a HEAD request or the dashboard (the owner opening their own website).
     * Call it per request, outside any cached rendering. It answers at once: the count is
     * written after the response has been sent, and a failure is logged, never thrown.
     */
    public function record(Request $request, string $workspaceId, string $websiteId, string $pageKey, Locale $locale): void;

    /**
     * The current workspace's visits for each day from $from to $to (both included), every
     * day present (zero when nothing was counted), oldest first. With $websiteId, that
     * website's only.
     *
     * @return array<string, VisitCounts> Y-m-d => counts
     */
    public function daily(CarbonImmutable $from, CarbonImmutable $to, ?string $websiteId = null): array;

    /**
     * The current workspace's visits from $from to $to (both included), per website that
     * had any.
     *
     * @return array<string, VisitCounts> website id => counts
     */
    public function byWebsite(CarbonImmutable $from, CarbonImmutable $to): array;
}
