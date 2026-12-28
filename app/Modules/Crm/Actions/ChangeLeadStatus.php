<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Events\LeadStatusChanged;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\Lead;
use Illuminate\Support\Facades\DB;

/**
 * Moves a lead along the pipeline (plan §6.4). Every change writes a
 * status_changed activity with the old and new status and the member who made
 * it, and stamps status_changed_at for the "acted on within 48h" metric.
 * Choosing the status the lead already has changes nothing. LeadStatusChanged
 * follows the commit (product events).
 *
 * A won lead makes its contact a customer (plan §6.1); nothing is copied.
 */
final class ChangeLeadStatus
{
    public function handle(Lead $lead, LeadStatus $status, User $actor): void
    {
        $from = $lead->status;

        if ($from === $status) {
            return;
        }

        DB::transaction(function () use ($lead, $from, $status, $actor): void {
            $lead->update(['status' => $status, 'status_changed_at' => now()]);

            CrmActivity::query()->create([
                'lead_id' => $lead->id,
                'contact_id' => $lead->contact_id,
                'type' => ActivityType::StatusChanged,
                'payload' => ['from' => $from->value, 'to' => $status->value],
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
