<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Sets or clears when to follow up a lead (P3-05), with a follow_up_changed entry on the
 * timeline under the member's name. A new time gets its own reminder (follow-up.due),
 * so the reminder mark is cleared. Setting the time it already has changes nothing.
 */
final class SetFollowUp
{
    /**
     * @param  CarbonImmutable|null  $at  in UTC, to the minute; null clears it
     */
    public function handle(Lead $lead, ?CarbonImmutable $at, User $actor): void
    {
        $from = $lead->next_follow_up_at !== null ? CarbonImmutable::instance($lead->next_follow_up_at)->utc() : null;
        $at = $at?->utc()->startOfMinute();

        $unchanged = $from === null ? $at === null : ($at !== null && $from->equalTo($at));

        if ($unchanged) {
            return;
        }

        DB::transaction(static function () use ($lead, $at, $from, $actor): void {
            $lead->update(['next_follow_up_at' => $at, 'follow_up_reminded_at' => null]);

            CrmActivity::query()->create([
                'lead_id' => $lead->id,
                'contact_id' => $lead->contact_id,
                'type' => ActivityType::FollowUpChanged,
                'payload' => ['at' => $at?->toIso8601String(), 'from' => $from?->toIso8601String()],
                'actor_id' => $actor->getKey(),
                'occurred_at' => now(),
            ]);
        });
    }
}
