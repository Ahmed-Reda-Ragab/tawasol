<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Crm\Events\AppointmentRequested;
use App\Modules\Notifications\Actions\QueueDeliveries;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;

/**
 * Tells the workspace about an appointment request (P3-16, plan §8.2): one delivery per
 * channel that wants appointment.requested, each sent by a queued job. Runs in the
 * appointment's workspace, so only that workspace's channels are ever used.
 */
final class SendAppointmentRequestedNotifications
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly QueueDeliveries $deliveries,
    ) {}

    public function handle(AppointmentRequested $event): void
    {
        $workspace = $this->workspaces->find($event->workspaceId);

        if ($workspace === null) {
            return;
        }

        $this->current->runAs($workspace, fn (): array => $this->deliveries->handle(NotificationEvent::AppointmentRequested, $event->appointmentId));
    }
}
