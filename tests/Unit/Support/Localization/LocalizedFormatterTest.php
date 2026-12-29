<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;

/*
 * Exact currency strings vary between ICU versions (symbols, invisible
 * direction marks), so money tests check digits and amounts, not the
 * whole string.
 */

const ARABIC_INDIC_DIGITS = '/[\x{0660}-\x{0669}\x{06F0}-\x{06F9}]/u';

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('formats numbers with Western digits in every language', function (Locale $locale): void {
    $formatted = (new LocalizedFormatter($locale))->number(1234567.891);

    expect($formatted)->toBe('1,234,567.89')
        ->not->toMatch(ARABIC_INDIC_DIGITS);
})->with(Locale::cases());

it('formats money from minor units using the currency\'s decimals', function (Locale $locale, int $minorUnits, string $currency, string $expectedAmount): void {
    $formatted = (new LocalizedFormatter($locale))->money($minorUnits, $currency);

    expect($formatted)->toContain($expectedAmount)
        ->not->toMatch(ARABIC_INDIC_DIGITS);
})->with(Locale::cases())->with([
    'Egyptian pound, 2 decimals' => [150050, 'EGP', '1,500.50'],
    'US dollar, 2 decimals' => [9900, 'USD', '99.00'],
    'Japanese yen, no decimals' => [1500, 'JPY', '1,500'],
    'Kuwaiti dinar, 3 decimals' => [12345, 'KWD', '12.345'],
]);

it('shows dates in the display timezone, not UTC', function (): void {
    $lateEveningUtc = CarbonImmutable::parse('2026-12-27 23:30:00', 'UTC');

    $formatter = new LocalizedFormatter(Locale::English, 'Africa/Cairo');

    expect($formatter->date($lateEveningUtc))->toBe('December 28, 2026')
        ->and($formatter->dateTime($lateEveningUtc))->toBe('December 28, 2026 1:30 AM');
});

it('names months in the formatter\'s language', function (Locale $locale, string $expected): void {
    $date = CarbonImmutable::parse('2026-12-27 10:00:00', 'UTC');

    expect((new LocalizedFormatter($locale))->date($date))->toBe($expected);
})->with([
    'Arabic' => [Locale::Arabic, '27 ديسمبر 2026'],
    'English' => [Locale::English, 'December 27, 2026'],
]);

it('names a month of a year without a day, in the formatter\'s language', function (Locale $locale, string $expected): void {
    expect((new LocalizedFormatter($locale))->monthYear(2021, 3))->toBe($expected);
})->with([
    'Arabic' => [Locale::Arabic, 'مارس 2021'],
    'English' => [Locale::English, 'March 2021'],
]);

it('describes past times relative to now in the formatter\'s language', function (Locale $locale, string $expected): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-27 12:00:00', 'UTC'));

    $fiveMinutesAgo = CarbonImmutable::parse('2026-12-27 11:55:00', 'UTC');

    expect((new LocalizedFormatter($locale))->relative($fiveMinutesAgo))->toBe($expected);
})->with([
    'Arabic' => [Locale::Arabic, 'منذ 5 دقائق'],
    'English' => [Locale::English, '5 minutes ago'],
]);
