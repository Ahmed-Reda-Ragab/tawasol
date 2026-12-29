<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\RecentLead;
use Carbon\CarbonImmutable;

/**
 * Lead counts for the owner's dashboard and website pages (P3-11, P3-12), for other
 * modules. Reads in the current workspace only. Spam never makes a lead, and deleted
 * leads are left out. Days are UTC days, like site analytics.
 */
interface LeadInsights
{
    /**
     * How many leads are still new (nobody has moved them on yet).
     */
    public function newCount(): int;

    /**
     * The newest leads that are still new, newest first.
     *
     * @return list<RecentLead>
     */
    public function latestNew(int $limit = 5): array;

    /**
     * Leads received on each day from $from to $to (both included), every day present,
     * oldest first. With $websiteId, that website's only.
     *
     * @return array<string, int> Y-m-d => leads
     */
    public function daily(CarbonImmutable $from, CarbonImmutable $to, ?string $websiteId = null): array;

    /**
     * Leads received from $from to $to (both included), per website that had any.
     *
     * @return array<string, int> website id => leads
     */
    public function byWebsite(CarbonImmutable $from, CarbonImmutable $to): array;
}
