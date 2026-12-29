<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Exceptions\TelegramChatUnavailable;
use App\Modules\Notifications\Exceptions\TelegramRequestFailed;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Telegram\TelegramBot;
use App\Modules\Notifications\Telegram\TelegramHtml;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * The settings page's "Send test message" (P1-16, plan §8.4 step 8), in the
 * channel owner's language. Sent right away, with the client's short timeout,
 * so the owner learns at once whether it works; a refused chat (403) stops
 * the channel like any other send.
 */
final class SendTelegramTestMessage
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly TelegramBot $bot,
        private readonly DisableTelegramChannels $disable,
    ) {}

    /**
     * @throws TelegramRequestFailed
     */
    public function handle(NotificationChannel $channel): void
    {
        $workspace = $this->current->require();
        $locale = $channel->loadMissing('user')->recipientLocale($workspace);
        $text = TelegramHtml::escape(__('notifications.telegram.test_message', ['workspace' => $workspace->name], $locale->value));

        try {
            $this->bot->sendMessage((string) $channel->address, $text);
        } catch (TelegramChatUnavailable $exception) {
            $this->disable->handle((string) $channel->address, DisabledReason::Blocked);

            throw $exception;
        }
    }
}
