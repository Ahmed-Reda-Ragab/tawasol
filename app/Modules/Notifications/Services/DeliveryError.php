<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use Illuminate\Support\Str;
use Throwable;

/**
 * What is kept of a failed send (plan §8.7: sanitized errors): the exception's
 * class and the start of its message on one line, short enough for last_error.
 */
final class DeliveryError
{
    private const int MAX_LENGTH = 500;

    public static function describe(Throwable $exception): string
    {
        $message = trim((string) preg_replace('/\s+/u', ' ', mb_scrub($exception->getMessage(), 'UTF-8')));
        $description = class_basename($exception).($message !== '' ? ': '.$message : '');

        return Str::limit($description, self::MAX_LENGTH - 3);
    }
}
