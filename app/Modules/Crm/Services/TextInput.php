<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

/**
 * Makes visitor text safe to store, so a submission is never refused by the
 * database (Principle 9): invalid UTF-8 is repaired, NUL bytes are removed and
 * the text is cut to the column's length.
 */
final class TextInput
{
    /**
     * The trimmed text, at most $maxLength characters, or null when nothing is left.
     */
    public static function clip(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $text = trim(str_replace("\0", '', mb_scrub((string) $value, 'UTF-8')));

        return $text === '' ? null : mb_substr($text, 0, $maxLength);
    }
}
