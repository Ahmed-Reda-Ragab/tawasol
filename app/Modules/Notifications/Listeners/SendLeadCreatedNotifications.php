<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Crm\Events\LeadCreated;
use App\Modules\Notifications\Actions\QueueDeliveries;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;

/**
 * Tells the workspace about a new lead (plan §8.5): one delivery per channel
 * that wants lead.created, each sent by a queued job, so the visitor's request
 * never waits for the mail provider. Runs in the lead's workspace, so only that
 * workspace's channels are ever used. An appointment request is told about once,
 * as appointment.requested (SendAppointmentRequestedNotifications).
 */
final class SendLeadCreatedNotifications
{
    private const string APPOINTMENT = 'appointment';

    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly QueueDeliveries $deliveries,
    ) {}

    public function handle(LeadCreated $event): void
    {
        $workspace = $event->formType === self::APPOINTMENT ? null : $this->workspaces->find($event->workspaceId);

        if ($workspace === null) {
            return;
        }

        $this->current->runAs($workspace, fn (): array => $this->deliveries->handle(NotificationEvent::LeadCreated, $event->leadId));
    }
}
