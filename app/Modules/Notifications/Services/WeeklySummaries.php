<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\DTOs\VisitCounts;
use App\Modules\Crm\Contracts\FollowUps;
use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Notifications\DTOs\WeeklySummary;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;

/**
 * Builds the current workspace's weekly summary, and its lines for the email and Telegram.
 * Days are UTC days, like site analytics; the week ends the day before $at.
 */
final class WeeklySummaries
{
    private const int QUIET_DAYS = 28;

    public function __construct(
        private readonly SiteVisits $visits,
        private readonly LeadInsights $leads,
        private readonly FollowUps $followUps,
    ) {}

    /**
     * Whether anyone visited in the last four weeks; without visits the summary stops by itself.
     */
    public function hasSomethingToSay(CarbonImmutable $at): bool
    {
        $yesterday = $at->utc()->startOfDay()->subDay();

        return $this->visitsBetween($yesterday->subDays(self::QUIET_DAYS - 1), $yesterday) > 0;
    }

    public function build(CarbonImmutable $at): WeeklySummary
    {
        $to = $at->utc()->startOfDay()->subDay();
        $from = $to->subDays(6);
        $visits = $this->visitsBetween($from, $to);
        $leads = array_sum($this->leads->daily($from, $to));
        $overdue = $this->followUps->overdueCount();
        $new = $this->leads->newCount();

        return new WeeklySummary(
            from: $from,
            to: $to,
            visits: $visits,
            previousVisits: $this->visitsBetween($from->subDays(7), $from->subDay()),
            leads: $leads,
            previousLeads: array_sum($this->leads->daily($from->subDays(7), $from->subDay())),
            overdueFollowUps: $overdue,
            newLeads: $new,
            tip: match (true) {
                $overdue > 0 => 'overdue',
                $new > 0 => 'new_leads',
                $visits === 0 => 'share',
                $leads === 0 => 'improve',
                default => 'review',
            },
        );
    }

    /**
     * The figures in the owner's language, each with last week's beside it where there is one.
     *
     * @return list<array{label: string, value: string}>
     */
    public function rows(WeeklySummary $summary, Locale $locale): array
    {
        $format = new LocalizedFormatter($locale, 'UTC');
        $line = static fn (string $key, array $replace = []): string => __('notifications.weekly_summary.'.$key, $replace, $locale->value);
        $compared = static fn (int $now, int $before): string => $line('compared', ['now' => $format->number($now), 'before' => $format->number($before)]);

        return [
            ['label' => $line('period'), 'value' => $format->date($summary->from).' – '.$format->date($summary->to)],
            ['label' => $line('visits'), 'value' => $compared($summary->visits, $summary->previousVisits)],
            ['label' => $line('leads'), 'value' => $compared($summary->leads, $summary->previousLeads)],
            ['label' => $line('new_leads'), 'value' => $format->number($summary->newLeads)],
            ['label' => $line('overdue'), 'value' => $format->number($summary->overdueFollowUps)],
        ];
    }

    private function visitsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return array_sum(array_map(static fn (VisitCounts $day): int => $day->visits, $this->visits->daily($from, $to)));
    }
}
