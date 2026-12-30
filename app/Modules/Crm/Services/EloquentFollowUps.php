<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Contracts\FollowUps;
use App\Modules\Crm\DTOs\FollowUpDue;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The follow-ups of the current workspace's open leads (P3-05): due by the end of today
 * in the owner's time zone (OwnerTimezone), overdue ones included. Overdue means the
 * time has passed. Also counts today's and the overdue ones apart, for the leads list.
 */
final readonly class EloquentFollowUps implements FollowUps
{
    public function __construct(private OwnerTimezone $timezone) {}

    public function due(int $limit = 5): array
    {
        $now = CarbonImmutable::now();

        return $this->dueByEndOfToday()
            ->with(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed()])
            ->orderBy('next_follow_up_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(static function (Lead $lead) use ($now): FollowUpDue {
                $dueAt = CarbonImmutable::instance($lead->next_follow_up_at ?? $now);

                return new FollowUpDue($lead->id, $lead->contact->displayName(), $dueAt, $dueAt->lessThan($now));
            })
            ->values()
            ->all();
    }

    public function dueCount(): int
    {
        return $this->dueByEndOfToday()->count();
    }

    public function overdueCount(): int
    {
        return $this->open()->where('next_follow_up_at', '<', CarbonImmutable::now())->count();
    }

    /**
     * How many follow-ups are still due later today, and how many are overdue.
     *
     * @return array{today: int, overdue: int}
     */
    public function counts(): array
    {
        $now = CarbonImmutable::now();

        return [
            'today' => $this->dueByEndOfToday()->where('next_follow_up_at', '>=', $now)->count(),
            'overdue' => $this->overdueCount(),
        ];
    }

    /**
     * The end of today in the owner's time zone, in UTC.
     */
    public function endOfToday(): CarbonImmutable
    {
        return CarbonImmutable::now($this->timezone->current())->endOfDay()->utc();
    }

    /**
     * @return Builder<Lead>
     */
    private function dueByEndOfToday(): Builder
    {
        return $this->open()->where('next_follow_up_at', '<=', $this->endOfToday());
    }

    /**
     * @return Builder<Lead>
     */
    private function open(): Builder
    {
        return Lead::query()
            ->whereNotNull('next_follow_up_at')
            ->whereNotIn('status', [LeadStatus::Won, LeadStatus::Lost]);
    }
}
