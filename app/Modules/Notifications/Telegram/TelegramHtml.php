<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use Illuminate\Support\Str;

/**
 * Text for Telegram's HTML parse mode (plan §8.3). Everything that is not our
 * own markup goes through text(), so visitor input cannot add formatting,
 * links or fake lines.
 */
final class TelegramHtml
{
    /**
     * Escapes <, >, & and quotes (Telegram knows &lt; &gt; &amp; &quot; and numeric entities).
     */
    public static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8');
    }

    /**
     * User text on one line, shortened, then escaped.
     */
    public static function text(string $text, int $limit = 100): string
    {
        $line = trim((string) preg_replace('/\s+/u', ' ', mb_scrub($text, 'UTF-8')));

        return self::escape(Str::limit($line, $limit));
    }

    public static function bold(string $html): string
    {
        return '<b>'.$html.'</b>';
    }

    public static function link(string $url, string $html): string
    {
        return '<a href="'.self::escape($url).'">'.$html.'</a>';
    }
}
