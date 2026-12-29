<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Crm\Events\LeadFollowUpDue;
use App\Modules\Notifications\Actions\QueueDeliveries;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;

/**
 * Reminds the workspace of a lead's follow-up (P3-05): one delivery per channel
 * that wants followup.due, keyed by the follow-up time, so the same time is never
 * sent twice and a new time is. Runs in the lead's workspace.
 */
final class SendFollowUpDueNotifications
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly QueueDeliveries $deliveries,
    ) {}

    public function handle(LeadFollowUpDue $event): void
    {
        $workspace = $this->workspaces->find($event->workspaceId);

        if ($workspace === null) {
            return;
        }

        $this->current->runAs($workspace, fn (): array => $this->deliveries->handle(NotificationEvent::FollowUpDue, $event->leadId, $event->dueAt));
    }
}
