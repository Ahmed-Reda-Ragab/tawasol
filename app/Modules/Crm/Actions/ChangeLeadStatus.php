<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\LostReason;
use App\Modules\Crm\Events\LeadStatusChanged;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\DB;

/**
 * Moves a lead along the pipeline (plan §6.4), from the lead's page or the
 * pipeline board. Every change writes a status_changed activity with the old
 * and new status and the member who made it, and stamps status_changed_at for
 * the "acted on within 48h" metric. Choosing the status the lead already has
 * changes nothing. LeadStatusChanged follows the commit (product events).
 *
 * Won and Lost close the lead (closed_at). Won keeps the optional value, in
 * minor units of the workspace currency; Lost keeps the optional reason, a
 * ready one (LostReason), the owner's own words, or both. All
 * are written on the activity too, so the timeline keeps them after the lead
 * moves again; reopening a lead clears them from the lead. Closing a lead also
 * clears its follow-up (P3-05): there is nothing left to follow up.
 *
 * A won lead makes its contact a customer (plan §6.1); nothing is copied.
 */
final readonly class ChangeLeadStatus
{
    public function __construct(private CurrentWorkspace $workspace) {}

    /**
     * @param  string|null  $lostReason  kept when the lead moves to Lost
     * @param  int|null  $value  minor units, kept when the lead moves to Won
     * @param  LostReason|null  $lostReasonCode  kept when the lead moves to Lost
     */
    public function handle(Lead $lead, LeadStatus $status, User $actor, ?string $lostReason = null, ?int $value = null, ?LostReason $lostReasonCode = null): void
    {
        $from = $lead->status;

        if ($from === $status) {
            return;
        }

        $value = $status === LeadStatus::Won ? $value : null;
        $lostReason = $status === LeadStatus::Lost && $lostReason !== null && trim($lostReason) !== '' ? trim($lostReason) : null;
        $lostReasonCode = $status === LeadStatus::Lost ? $lostReasonCode : null;
        $currency = $value !== null ? $this->workspace->require()->currency : null;

        DB::transaction(function () use ($lead, $from, $status, $actor, $value, $currency, $lostReason, $lostReasonCode): void {
            $lead->update([
                'status' => $status,
                'status_changed_at' => now(),
                'closed_at' => $status->isClosed() ? now() : null,
                'value_amount' => $value,
                'currency' => $currency,
                'lost_reason_code' => $lostReasonCode,
                'lost_reason' => $lostReason,
                ...($status->isClosed() ? ['next_follow_up_at' => null, 'follow_up_reminded_at' => null] : []),
            ]);

            CrmActivity::query()->create([
                'lead_id' => $lead->id,
                'contact_id' => $lead->contact_id,
                'type' => ActivityType::StatusChanged,
                'payload' => array_filter([
                    'from' => $from->value,
                    'to' => $status->value,
                    'value' => $value,
                    'currency' => $currency,
                    'reason_code' => $lostReasonCode?->value,
                    'reason' => $lostReason,
                ], static fn (string|int|null $item): bool => $item !== null),
                'actor_id' => $actor->getKey(),
                'occurred_at' => now(),
            ]);

            if ($status === LeadStatus::Won) {
                Contact::query()->whereKey($lead->contact_id)->update(['lifecycle_stage' => ContactLifecycleStage::Customer]);
            }

            LeadStatusChanged::dispatch($lead->id, $lead->workspace_id, $from->value, $status->value, (int) $actor->getKey());
        });
    }
}
