<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationPreference;

/**
 * Saves which events a channel is told about (P1-18, P3-10, plan §8.2): one row per
 * event shown on the form (every event of the catalog by default) that the channel
 * can carry, on when it is in the list. QueueDeliveries reads them.
 */
final class UpdateNotificationPreferences
{
    /**
     * @param  list<NotificationEvent>  $enabledEvents
     * @param  list<NotificationEvent>|null  $shownEvents  the events the form showed; null for all
     */
    public function handle(NotificationChannel $channel, array $enabledEvents, ?array $shownEvents = null): void
    {
        foreach ($shownEvents ?? NotificationEvent::cases() as $event) {
            if (! $event->allowsChannel($channel->type)) {
                continue;
            }

            NotificationPreference::query()->updateOrCreate(
                ['channel_id' => $channel->id, 'event' => $event],
                ['enabled' => in_array($event, $enabledEvents, true)],
            );
        }

        $channel->unsetRelation('preferences');
    }
}
