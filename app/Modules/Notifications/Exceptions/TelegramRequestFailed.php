<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Exceptions;

use RuntimeException;

/**
 * A Bot API call that did not succeed: Telegram answered with an error, or could
 * not be reached in time. The message never holds the bot token (it is part of
 * the API address), so it is safe for delivery errors and logs.
 */
class TelegramRequestFailed extends RuntimeException
{
    public static function answered(string $method, int $code, string $description): self
    {
        return new self("Telegram {$method} failed ({$code}): {$description}", $code);
    }

    public static function unreachable(string $method): self
    {
        return new self("Telegram {$method} failed: the Bot API could not be reached.");
    }

    public static function notConfigured(): self
    {
        return new self('Telegram is not configured: set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_USERNAME.');
    }
}
