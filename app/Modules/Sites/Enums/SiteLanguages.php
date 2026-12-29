<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

use App\Enums\Locale;

/**
 * The language choice when creating a website, and on its page later (P2-09): one
 * language, or both with one first, the default.
 */
enum SiteLanguages: string
{
    case Arabic = 'ar';
    case English = 'en';
    case ArabicAndEnglish = 'ar_en';
    case EnglishAndArabic = 'en_ar';

    public static function startingWith(Locale $locale): self
    {
        return $locale === Locale::English ? self::English : self::Arabic;
    }

    /**
     * The choice that gives these languages, the default first.
     *
     * @param  list<Locale>  $locales
     */
    public static function of(array $locales): self
    {
        $default = $locales[0] ?? Locale::default();

        if (count($locales) < 2) {
            return $default === Locale::English ? self::English : self::Arabic;
        }

        return $default === Locale::English ? self::EnglishAndArabic : self::ArabicAndEnglish;
    }

    /**
     * The website's languages, its default first.
     *
     * @return list<Locale>
     */
    public function locales(): array
    {
        return match ($this) {
            self::Arabic => [Locale::Arabic],
            self::English => [Locale::English],
            self::ArabicAndEnglish => [Locale::Arabic, Locale::English],
            self::EnglishAndArabic => [Locale::English, Locale::Arabic],
        };
    }

    public function label(): string
    {
        return __('websites.languages.'.$this->value);
    }
}
