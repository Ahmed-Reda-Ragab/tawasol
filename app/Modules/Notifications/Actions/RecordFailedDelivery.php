<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Services\DeliveryError;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Marks a delivery failed once the queue has given up on it (plan §8.5), and
 * writes one line to the ops log with ids only, never the recipient or the lead.
 * A channel that keeps failing is reported to the owner (AlertFailingChannel).
 *
 * System code: it finds the delivery whatever workspace is current, because a
 * job can fail before its workspace is restored.
 */
final class RecordFailedDelivery
{
    public function __construct(private readonly AlertFailingChannel $alertFailingChannel) {}

    public function handle(string $deliveryId, ?Throwable $exception): void
    {
        $delivery = NotificationDelivery::withoutWorkspaceScope()->find($deliveryId);

        if ($delivery === null || $delivery->status !== DeliveryStatus::Pending) {
            return;
        }

        $delivery->update([
            'status' => DeliveryStatus::Failed,
            'last_error' => $exception !== null ? DeliveryError::describe($exception) : ($delivery->last_error ?? 'Failed.'),
        ]);

        Log::channel('ops')->warning('Notification delivery failed.', [
            'delivery_id' => $delivery->id,
            'workspace_id' => $delivery->workspace_id,
            'channel_id' => $delivery->channel_id,
            'event' => $delivery->event->value,
            'attempts' => $delivery->attempts,
            'error' => $exception !== null ? $exception::class : null,
        ]);

        $this->alertFailingChannel->handle($delivery);
    }
}
