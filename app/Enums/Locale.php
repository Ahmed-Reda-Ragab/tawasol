<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The languages the product supports (ADR-001).
 *
 * Adding a language means a new case here and a new lang/ folder.
 */
enum Locale: string
{
    case Arabic = 'ar';
    case English = 'en';

    /**
     * The configured default (APP_LOCALE), or Arabic when it is not supported.
     */
    public static function default(): self
    {
        return self::tryFrom((string) config('app.locale')) ?? self::Arabic;
    }

    /**
     * The locale of the current request.
     */
    public static function current(): self
    {
        return self::tryFrom(app()->getLocale()) ?? self::default();
    }

    /**
     * Supported locale codes, the default first.
     *
     * @return list<string>
     */
    public static function codes(): array
    {
        $default = self::default();
        $others = array_filter(self::cases(), static fn (self $locale): bool => $locale !== $default);

        return array_map(static fn (self $locale): string => $locale->value, [$default, ...array_values($others)]);
    }

    /**
     * The value for the HTML dir attribute.
     */
    public function direction(): string
    {
        return match ($this) {
            self::Arabic => 'rtl',
            self::English => 'ltr',
        };
    }

    /**
     * The language's name in its own language, as shown in language switchers.
     */
    public function nativeName(): string
    {
        return match ($this) {
            self::Arabic => 'العربية',
            self::English => 'English',
        };
    }

    /**
     * The ICU locale used to format numbers: Western digits in every language.
     */
    public function numberFormattingLocale(): string
    {
        return $this->value.'@numbers=latn';
    }
}
