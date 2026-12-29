<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Models\NotificationChannel;

/**
 * The owner's Disconnect (P1-16): the channel stops and forgets the chat id and
 * name. The row stays, so its preferences and past deliveries survive, and a
 * new connection reuses it. Pending deliveries are skipped when their job runs.
 */
final class DisconnectTelegram
{
    public function handle(NotificationChannel $channel): void
    {
        $channel->update([
            'address' => null,
            'verified_at' => null,
            'enabled' => false,
            'disabled_reason' => DisabledReason::Disconnected,
            'disabled_at' => now(),
            'settings' => ['hide_contact_details' => $channel->hidesContactDetails(), 'chat_name' => null],
        ]);
    }
}
