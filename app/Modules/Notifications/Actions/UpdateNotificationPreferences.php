<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationPreference;

/**
 * Saves which events a channel is told about (P1-18, plan §8.2): one row per
 * event of the catalog, on when it is in the list. QueueDeliveries reads them.
 */
final class UpdateNotificationPreferences
{
    /**
     * @param  list<NotificationEvent>  $enabledEvents
     */
    public function handle(NotificationChannel $channel, array $enabledEvents): void
    {
        foreach (NotificationEvent::cases() as $event) {
            NotificationPreference::query()->updateOrCreate(
                ['channel_id' => $channel->id, 'event' => $event],
                ['enabled' => in_array($event, $enabledEvents, true)],
            );
        }

        $channel->unsetRelation('preferences');
    }
}
