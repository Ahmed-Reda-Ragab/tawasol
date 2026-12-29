<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Contracts\LeadInsights;
use App\Modules\Crm\DTOs\RecentLead;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Lead;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reads through the workspace scope. Daily counts group the leads' times in PHP, so the
 * same code runs on SQLite and MySQL; a dashboard period holds few leads.
 */
final class EloquentLeadInsights implements LeadInsights
{
    public function newCount(): int
    {
        return Lead::query()->where('status', LeadStatus::New)->count();
    }

    public function latestNew(int $limit = 5): array
    {
        return Lead::query()
            ->with(['contact' => static fn (BelongsTo $contact): BelongsTo => $contact->withTrashed()])
            ->where('status', LeadStatus::New)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(static fn (Lead $lead): RecentLead => new RecentLead(
                id: $lead->id,
                contactName: $lead->contact->displayName(),
                formType: $lead->form_type?->value,
                websiteId: $lead->website_id,
                createdAt: CarbonImmutable::instance($lead->created_at ?? now()),
            ))
            ->values()
            ->all();
    }

    public function daily(CarbonImmutable $from, CarbonImmutable $to, ?string $websiteId = null): array
    {
        $days = [];

        foreach (CarbonPeriod::create($from->startOfDay(), $to->startOfDay()) as $date) {
            $days[$date->toDateString()] = 0;
        }

        $times = $this->between($from, $to)
            ->when($websiteId !== null, static fn (Builder $query): Builder => $query->where('website_id', $websiteId))
            ->pluck('created_at');

        foreach ($times as $time) {
            $day = CarbonImmutable::parse($time)->utc()->toDateString();

            if (array_key_exists($day, $days)) {
                $days[$day]++;
            }
        }

        return $days;
    }

    public function byWebsite(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->between($from, $to)
            ->whereNotNull('website_id')
            ->toBase()
            ->select('website_id')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('website_id')
            ->pluck('aggregate', 'website_id')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }

    /**
     * @return Builder<Lead>
     */
    private function between(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Lead::query()->whereBetween('created_at', [$from->utc()->startOfDay(), $to->utc()->endOfDay()]);
    }
}
