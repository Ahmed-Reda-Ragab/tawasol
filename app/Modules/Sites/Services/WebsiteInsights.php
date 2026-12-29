<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\DTOs\VisitCounts;
use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Sites\Models\Website;
use Carbon\CarbonImmutable;

/**
 * "Visits and leads this week" for the websites list and a website's page (P3-11), read
 * from site analytics and the CRM through their contracts. A week is the last 7 UTC days,
 * today included.
 */
final class WebsiteInsights
{
    public const int WEEK_DAYS = 7;

    public const int CHART_DAYS = 30;

    public function __construct(
        private readonly SiteVisits $visits,
        private readonly LeadInsights $leads,
    ) {}

    /**
     * The website's visits, visitors and leads this week.
     *
     * @return array{visits: int, visitors: int, leads: int}
     */
    public function week(Website $website): array
    {
        [$from, $to] = $this->period(self::WEEK_DAYS);

        $visits = array_reduce($this->visits->daily($from, $to, $website->id), static fn (VisitCounts $total, VisitCounts $day): VisitCounts => $total->plus($day), new VisitCounts);

        return [
            'visits' => $visits->visits,
            'visitors' => $visits->uniqueVisitors,
            'leads' => array_sum($this->leads->daily($from, $to, $website->id)),
        ];
    }

    /**
     * Every website's visits and leads this week, by website id (zero when it had none).
     *
     * @param  iterable<Website>  $websites
     * @return array<string, array{visits: int, leads: int}>
     */
    public function weekForEach(iterable $websites): array
    {
        [$from, $to] = $this->period(self::WEEK_DAYS);
        $visits = $this->visits->byWebsite($from, $to);
        $leads = $this->leads->byWebsite($from, $to);
        $week = [];

        foreach ($websites as $website) {
            $week[$website->id] = [
                'visits' => ($visits[$website->id] ?? new VisitCounts)->visits,
                'leads' => $leads[$website->id] ?? 0,
            ];
        }

        return $week;
    }

    /**
     * The website's visits and leads on each of the last CHART_DAYS days, oldest first.
     *
     * @return list<array{date: CarbonImmutable, visits: int, leads: int}>
     */
    public function days(Website $website): array
    {
        [$from, $to] = $this->period(self::CHART_DAYS);
        $leads = $this->leads->daily($from, $to, $website->id);
        $days = [];

        foreach ($this->visits->daily($from, $to, $website->id) as $date => $counts) {
            $days[] = ['date' => CarbonImmutable::parse($date, 'UTC'), 'visits' => $counts->visits, 'leads' => $leads[$date] ?? 0];
        }

        return $days;
    }

    /**
     * The first and last day of the last $days days, today included.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function period(int $days): array
    {
        $today = CarbonImmutable::now('UTC')->startOfDay();

        return [$today->subDays($days - 1), $today];
    }
}
