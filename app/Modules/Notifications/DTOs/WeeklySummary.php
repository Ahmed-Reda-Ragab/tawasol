<?php

declare(strict_types=1);

namespace App\Modules\Notifications\DTOs;

use Carbon\CarbonImmutable;

/**
 * A workspace's week (weekly.summary): seven days from $from to $to, the seven days before for
 * comparison, what waits for the owner now, and one tip (a key of notifications.weekly_summary.tips).
 */
final readonly class WeeklySummary
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public int $visits,
        public int $previousVisits,
        public int $leads,
        public int $previousLeads,
        public int $overdueFollowUps,
        public int $newLeads,
        public string $tip,
    ) {}
}
