<?php

declare(strict_types=1);

namespace App\Support\Localization;

use App\Enums\Locale;
use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Number;
use NumberFormatter;

/**
 * Formats numbers, money and dates for one locale and timezone (plan §10).
 *
 * Numbers use Western digits in every language. Dates are stored in UTC and
 * shown in the given timezone: for the current request, the signed-in user's,
 * else the current workspace's, else Africa/Cairo.
 */
final readonly class LocalizedFormatter
{
    public const string DEFAULT_TIMEZONE = 'Africa/Cairo';

    public function __construct(
        private Locale $locale,
        private string $timezone = self::DEFAULT_TIMEZONE,
    ) {}

    /**
     * The language this formatter writes in.
     */
    public function locale(): Locale
    {
        return $this->locale;
    }

    /**
     * A formatter for the current request's locale and time zone.
     */
    public static function current(): self
    {
        return new self(Locale::current(), self::currentTimezone());
    }

    /**
     * Owners see their own time zone; visitors of a public site and queued
     * emails see the workspace's.
     */
    private static function currentTimezone(): string
    {
        $user = auth()->user();
        $userTimezone = $user instanceof User ? $user->timezone : null;

        return $userTimezone ?? app(CurrentWorkspace::class)->get()->timezone ?? self::DEFAULT_TIMEZONE;
    }

    /**
     * 1234567.891 → "1,234,567.89".
     */
    public function number(int|float $value, int $maxDecimals = 2): string
    {
        return (string) Number::format($value, maxPrecision: $maxDecimals, locale: $this->locale->numberFormattingLocale());
    }

    /**
     * An amount stored in minor units: (150050, 'EGP') → "EGP 1,500.50" / "1,500.50 ج.م.".
     */
    public function money(int $minorUnits, string $currency): string
    {
        $amount = $minorUnits / (10 ** $this->fractionDigits($currency));

        return (string) Number::currency($amount, in: $currency, locale: $this->locale->numberFormattingLocale());
    }

    /**
     * "27 ديسمبر 2026" / "December 27, 2026".
     */
    public function date(DateTimeInterface $value): string
    {
        return $this->inDisplayZone($value)->isoFormat('LL');
    }

    /**
     * "27 ديسمبر 2026 17:30" / "December 27, 2026 5:30 PM".
     */
    public function dateTime(DateTimeInterface $value): string
    {
        return $this->inDisplayZone($value)->isoFormat('LLL');
    }

    /**
     * A month without a day, such as the start of a job: (2021, 3) → "مارس 2021" / "March 2021".
     * It is a calendar value, so no time zone applies.
     */
    public function monthYear(int $year, int $month): string
    {
        return CarbonImmutable::createFromDate($year, $month, 1)->locale($this->locale->value)->isoFormat('MMMM YYYY');
    }

    /**
     * A time of day without a date, such as an opening hour: "17:30" → "17:30" / "5:30 PM".
     * It is a wall-clock value, so no time zone applies.
     */
    public function timeOfDay(string $time): string
    {
        return CarbonImmutable::createFromFormat('!H:i', $time)->locale($this->locale->value)->isoFormat('LT');
    }

    /**
     * A calendar day without a time, such as a requested appointment day: "2027-01-02" →
     * "السبت، 2 يناير 2027" / "Saturday, January 2, 2027". No time zone applies.
     */
    public function calendarDay(string $date): string
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $date)->locale($this->locale->value)->isoFormat($this->locale === Locale::Arabic ? 'dddd، LL' : 'dddd, LL');
    }

    /**
     * A moment with its weekday, such as a confirmed appointment: "السبت، 2 يناير 2027، 17:30" /
     * "Saturday, January 2, 2027, 5:30 PM", in the formatter's time zone.
     */
    public function dayAndTime(DateTimeInterface $value): string
    {
        return $this->inDisplayZone($value)->isoFormat($this->locale === Locale::Arabic ? 'dddd، LL، LT' : 'dddd, LL, LT');
    }

    /**
     * "منذ 5 دقائق" / "5 minutes ago".
     */
    public function relative(DateTimeInterface $value): string
    {
        return $this->inDisplayZone($value)->diffForHumans();
    }

    private function inDisplayZone(DateTimeInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value)
            ->setTimezone($this->timezone)
            ->locale($this->locale->value);
    }

    /**
     * Minor-unit digits for an ISO 4217 currency: EGP 2, JPY 0, KWD 3.
     */
    private function fractionDigits(string $currency): int
    {
        $formatter = new NumberFormatter('en@currency='.$currency, NumberFormatter::CURRENCY);

        return (int) $formatter->getAttribute(NumberFormatter::FRACTION_DIGITS);
    }
}
