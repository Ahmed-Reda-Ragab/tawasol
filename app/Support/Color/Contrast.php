<?php

declare(strict_types=1);

namespace App\Support\Color;

use InvalidArgumentException;

/**
 * WCAG 2.x contrast between two #rrggbb colours (https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio).
 *
 * AA asks for 4.5:1 for body text and 3:1 for large text and graphical parts.
 * resources/js/style-panel.js repeats this math for the style panel's live check.
 */
final class Contrast
{
    public const float AA_TEXT = 4.5;

    public const float AA_GRAPHICS = 3.0;

    /**
     * Relative luminance, from 0 (black) to 1 (white).
     */
    public static function luminance(string $hex): float
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/iD', $hex, $channels) !== 1) {
            throw new InvalidArgumentException("[{$hex}] is not a #rrggbb colour.");
        }

        [$red, $green, $blue] = array_map(static function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, array_slice($channels, 1));

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /**
     * The contrast ratio, from 1 (the same colour) to 21 (black on white). The order does not matter.
     */
    public static function ratio(string $first, string $second): float
    {
        $lighter = max(self::luminance($first), self::luminance($second));
        $darker = min(self::luminance($first), self::luminance($second));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * Of the candidates, the one that reads best on the background; the first wins a tie.
     *
     * @param  non-empty-list<string>  $candidates
     */
    public static function bestOn(string $background, array $candidates): string
    {
        $best = $candidates[0];

        foreach ($candidates as $candidate) {
            if (self::ratio($candidate, $background) > self::ratio($best, $background)) {
                $best = $candidate;
            }
        }

        return $best;
    }
}
