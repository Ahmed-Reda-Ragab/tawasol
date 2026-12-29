<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Notifications\Actions\DeliverNotification;
use App\Modules\Notifications\Actions\RecordFailedDelivery;
use App\Modules\Notifications\Exceptions\TelegramRateLimited;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Sends one notification delivery (plan §8.5). A send that fails is tried 4
 * times, 1, 5 and 15 minutes apart; then the delivery is marked failed and
 * logged on the ops channel. When Telegram asks to slow down (429), the job
 * goes back on the queue for the seconds Telegram gave (retry_after). That is
 * not a failure, so it does not use up one of the 4 tries; the job still runs
 * at most 20 times in all, so a chat that keeps limiting the rate cannot hold
 * it forever. Carries the delivery id only, never personal data, and runs in
 * the workspace it was dispatched from.
 */
final class SendDelivery implements ShouldQueue
{
    use Queueable;

    /**
     * Failed sends allowed before the delivery is marked failed (the queue counts them in the cache).
     */
    public int $maxExceptions = 4;

    /**
     * Runs allowed in all, each wait Telegram asks for included.
     */
    public int $tries = 20;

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
        try {
            $deliver->handle($this->deliveryId, $this->attempts());
        } catch (TelegramRateLimited $limited) {
            $this->release($limited->retryAfter);
        }
    }

    public function failed(?Throwable $exception): void
    {
        app(RecordFailedDelivery::class)->handle($this->deliveryId, $exception);
    }
}
