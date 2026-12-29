<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Exceptions;

/**
 * Telegram asked us to slow down (429). The job is released and tried again
 * after retryAfter seconds (plan §8.5: about 1 message per second per chat).
 */
final class TelegramRateLimited extends TelegramRequestFailed
{
    public int $retryAfter = 1;

    public static function after(string $method, int $retryAfter, string $description): self
    {
        $exception = new self("Telegram {$method} failed (429): {$description}", 429);
        $exception->retryAfter = max(1, $retryAfter);

        return $exception;
    }
}
