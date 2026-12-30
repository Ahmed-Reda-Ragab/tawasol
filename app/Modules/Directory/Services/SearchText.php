<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

/**
 * Text as the directory search compares it: lowercase, without diacritics or tatweel, with the
 * letters Arabic writers swap made equal (أ إ آ → ا, ى → ي, ة → ه, ؤ → و, ئ → ي) and
 * everything that is not a letter or a digit read as a space.
 */
final class SearchText
{
    private const array SAME = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي', 'ـ' => '',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    private const int MAX_WORDS = 6;

    public static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower(mb_scrub($text, 'UTF-8')), self::SAME);
        $text = (string) preg_replace('/\p{M}+/u', '', $text);

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    /**
     * The words of a search, at most MAX_WORDS.
     *
     * @return list<string>
     */
    public static function words(string $search): array
    {
        $text = self::normalize($search);

        return $text === '' ? [] : array_slice(array_values(array_unique(explode(' ', $text))), 0, self::MAX_WORDS);
    }
}
