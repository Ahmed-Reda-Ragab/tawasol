<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * Why a Telegram channel stopped (plan §8.4), shown to the owner on the
 * notification settings page.
 */
enum DisabledReason: string
{
    /** The owner sent /stop to the bot. */
    case Stopped = 'stopped';

    /** The owner blocked the bot, or Telegram refused a message (403, chat not found). */
    case Blocked = 'blocked';

    /** The owner pressed Disconnect; the chat id is forgotten. */
    case Disconnected = 'disconnected';

    /**
     * The sentence the settings page shows for it, in the current language.
     */
    public function explanation(): string
    {
        return __('notifications.settings.telegram.disabled.'.$this->value);
    }
}
