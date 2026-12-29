<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Theme;
use Illuminate\Foundation\Vite;
use Illuminate\Support\HtmlString;

/**
 * The font tags of a website page (P2-15): the theme's @font-face rules and font preloads
 * from the Vite font manifest, as @fonts prints them, keeping only the preloads of the
 * page language's script.
 *
 * Every font ships an Arabic and a Latin file per weight (vite.config.js). The browser
 * downloads a file only when the page draws a glyph in its unicode-range, but a preload
 * downloads it regardless: an English page spent 45–140 KB on Arabic files it never drew,
 * competing with the theme's render-blocking stylesheet on a phone connection. The files of
 * the other script still load when the page needs them (the language switcher's own name,
 * a Latin email on an Arabic page). A preload whose file has no unicode-range in the rules,
 * as from the Vite dev server, is kept.
 */
final class SiteFonts
{
    public function __construct(private readonly Vite $vite) {}

    public function tags(Theme $theme, Locale $locale): HtmlString
    {
        $html = $this->vite->fonts($theme->fontAliases())->toHtml();
        $ranges = $this->unicodeRanges($html);
        $letter = self::letterOf($locale);

        $kept = preg_replace_callback('/<link\b[^>]*\brel="preload"[^>]*>\R?/', function (array $tag) use ($ranges, $letter): string {
            preg_match('/\bhref="([^"]+)"/', $tag[0], $href);
            $range = $ranges[self::pathOf(html_entity_decode($href[1] ?? ''))] ?? null;

            return $range === null || self::covers($range, $letter) ? $tag[0] : '';
        }, $html);

        return new HtmlString($kept ?? $html);
    }

    /**
     * A letter of the language's script, looked up in each file's unicode-range.
     */
    private static function letterOf(Locale $locale): int
    {
        return match ($locale) {
            Locale::Arabic => 0x0627,
            Locale::English => 0x0041,
        };
    }

    /**
     * The unicode-range of each font file the @font-face rules name, by URL path.
     *
     * @return array<string, string>
     */
    private function unicodeRanges(string $html): array
    {
        $ranges = [];
        preg_match_all('/@font-face\s*\{([^}]*)\}/', $html, $faces);

        foreach ($faces[1] as $face) {
            if (preg_match('/unicode-range:\s*([^;}]+)/', $face, $range) !== 1) {
                continue;
            }

            preg_match_all('/url\(\s*["\']?([^"\')]+)["\']?\s*\)/', $face, $urls);

            foreach ($urls[1] as $url) {
                $ranges[self::pathOf($url)] = trim($range[1]);
            }
        }

        return $ranges;
    }

    /**
     * Whether a unicode-range ("U+0000-00FF,U+0131,U+4??") includes the code point.
     */
    private static function covers(string $range, int $codePoint): bool
    {
        foreach (explode(',', $range) as $part) {
            if (preg_match('/^\s*U\+([0-9A-F?]+)(?:-([0-9A-F]+))?\s*$/i', $part, $bounds) !== 1) {
                continue;
            }

            $start = (int) hexdec(str_replace('?', '0', $bounds[1]));
            $end = isset($bounds[2]) && $bounds[2] !== '' ? (int) hexdec($bounds[2]) : (int) hexdec(str_replace('?', 'F', $bounds[1]));

            if ($codePoint >= $start && $codePoint <= $end) {
                return true;
            }
        }

        return false;
    }

    private static function pathOf(string $url): string
    {
        return (string) parse_url($url, PHP_URL_PATH);
    }
}
