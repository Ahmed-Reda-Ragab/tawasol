<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Models\NotificationChannel;

/**
 * Saves a Telegram channel's options (P1-17): "hide contact details" leaves the
 * phone and email out of its alerts.
 */
final class UpdateTelegramOptions
{
    public function handle(NotificationChannel $channel, bool $hideContactDetails): void
    {
        $channel->update([
            'settings' => [...($channel->settings ?? []), 'hide_contact_details' => $hideContactDetails],
        ]);
    }
}
