<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Actions\DeliverNotification;
use App\Modules\Notifications\Actions\RecordFailedDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one notification delivery (plan §8.5). Tried 4 times, 1, 5 and 15
 * minutes apart; then the delivery is marked failed and logged on the ops
 * channel. Carries the delivery id only, never personal data, and runs in the
 * workspace it was dispatched from.
 */
final class SendDelivery implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(public readonly string $deliveryId) {}

    /**
     * Seconds to wait before each retry.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(DeliverNotification $deliver): void
    {
        $deliver->handle($this->deliveryId, $this->attempts());
    }

    public function failed(?Throwable $exception): void
    {
        app(RecordFailedDelivery::class)->handle($this->deliveryId, $exception);
    }
}
