<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

/**
 * What the bot answers to an update: sent with sendMessage by telegram:poll,
 * or returned as the webhook response, so the webhook makes no API call itself.
 */
final readonly class TelegramReply
{
    public function __construct(
        public string $chatId,
        public string $html,
    ) {}

    /**
     * The webhook response body that makes Telegram send this reply.
     *
     * @return array<string, mixed>
     */
    public function toWebhookResponse(): array
    {
        return ['method' => 'sendMessage', ...TelegramBot::message($this->chatId, $this->html)];
    }
}
