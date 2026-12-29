<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Exceptions;

/**
 * Telegram will not deliver to the chat (403: the bot was blocked or the user
 * is deactivated; 400: chat not found). Retrying cannot help, so the channel
 * is disabled (plan §8.4).
 */
final class TelegramChatUnavailable extends TelegramRequestFailed
{
    public static function refused(string $method, int $code, string $description): self
    {
        return new self("Telegram {$method} failed ({$code}): {$description}", $code);
    }
}
