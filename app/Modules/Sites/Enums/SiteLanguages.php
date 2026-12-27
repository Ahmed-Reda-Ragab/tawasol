<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

use App\Enums\Locale;

/**
 * The language choice when creating a website: one language, or both with one first.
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
