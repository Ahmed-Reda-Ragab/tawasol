<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Jobs\SendDelivery;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Support\Tenancy\CurrentWorkspace;
use Throwable;

/**
 * Turns an event into deliveries (plan §8.5): one per channel of the current
 * workspace that wants it (enabled, the event on in its preferences, a kind of
 * channel the event can go through, never the failing channel itself for
 * channel.failing, and for Telegram, a bot and a plan that allow it), each with a unique idempotency
 * key, then one queued SendDelivery job per new delivery. The same event a
 * second time finds its deliveries already there and sends nothing again.
 *
 * Nothing here may fail the code that raised the event: a job that cannot be
 * queued is reported and its delivery stays pending.
 */
final class QueueDeliveries
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly EnsureOwnerMailChannel $ownerMailChannel,
        private readonly TelegramAvailability $telegram,
    ) {}

    /**
     * @param  string|null  $occurrence  which time of an event that can happen again, e.g. a follow-up's time
     * @return list<NotificationDelivery> the deliveries created now
     */
    public function handle(NotificationEvent $event, string $subjectId, ?string $occurrence = null): array
    {
        $this->ownerMailChannel->handle();
        $telegramAllowed = $this->telegram->isAllowedIn($this->current->require());

        $channels = NotificationChannel::query()
            ->where('enabled', true)
            ->with('preferences')
            ->orderBy('id')
            ->get()
            ->filter(static fn (NotificationChannel $channel): bool => $channel->wants($event)
                && $event->allowsChannel($channel->type)
                && ! ($event === NotificationEvent::ChannelFailing && $channel->id === $subjectId)
                && ($channel->type !== ChannelType::Telegram || ($telegramAllowed && $channel->address !== null)));

        $created = [];

        foreach ($channels as $channel) {
            $delivery = NotificationDelivery::query()->firstOrCreate(
                ['idempotency_key' => NotificationDelivery::idempotencyKey($event, $subjectId, $channel->id, $occurrence)],
                ['channel_id' => $channel->id, 'event' => $event, 'subject_id' => $subjectId, 'status' => DeliveryStatus::Pending],
            );

            if ($delivery->wasRecentlyCreated) {
                $created[] = $delivery;
            }
        }

        foreach ($created as $delivery) {
            try {
                SendDelivery::dispatch($delivery->id);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $created;
    }
}
