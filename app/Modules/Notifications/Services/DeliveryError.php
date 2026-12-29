<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use Illuminate\Support\Str;
use Throwable;

/**
 * What is kept of a failed send (plan §8.7: sanitized errors): the exception's
 * class and the start of its message on one line, short enough for last_error,
 * with email addresses and secrets (Telegram bot tokens, bearer tokens) blanked
 * out, so the delivery log never shows a recipient or a credential (P3-10).
 */
final class DeliveryError
{
    private const int MAX_LENGTH = 500;

    /**
     * Pattern => replacement, applied in order.
     *
     * @var array<string, string>
     */
    private const array SECRETS = [
        '~/bot[^/\s]+~i' => '/bot[token]',
        '~\b\d{5,}:[A-Za-z0-9_-]{20,}\b~' => '[token]',
        '~\bBearer\s+\S+~i' => 'Bearer [token]',
        '~[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}~iu' => '[email]',
    ];

    public static function describe(Throwable $exception): string
    {
        $message = trim((string) preg_replace('/\s+/u', ' ', mb_scrub($exception->getMessage(), 'UTF-8')));
        $description = class_basename($exception).($message !== '' ? ': '.$message : '');

        return Str::limit(self::sanitize($description), self::MAX_LENGTH - 3);
    }

    /**
     * The text with email addresses and secrets blanked out.
     */
    public static function sanitize(string $text): string
    {
        return (string) preg_replace(array_keys(self::SECRETS), array_values(self::SECRETS), $text);
    }
}
