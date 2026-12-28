<?php

declare(strict_types=1);

use App\Support\Phone\PhoneNumber;

it('gives the E.164 form of a number typed in any common way', function (string $typed): void {
    expect(PhoneNumber::toE164($typed, 'EG'))->toBe('+201012345678');
})->with([
    'Egyptian mobile' => '01012345678',
    'international, with spaces' => '+20 10 1234 5678',
    'international prefix 00' => '00201012345678',
    'with dashes' => '010-1234-5678',
    'Arabic-Indic digits' => '٠١٠١٢٣٤٥٦٧٨',
    'Eastern Arabic-Indic digits' => '۰۱۰۱۲۳۴۵۶۷۸',
    'Arabic-Indic digits, international' => '+٢٠ ١٠ ١٢٣٤ ٥٦٧٨',
]);

it('reads a number without a country code in the given region', function (): void {
    expect(PhoneNumber::toE164('0501234567', 'SA'))->toBe('+966501234567');
});

it('gives null for anything that is not a valid phone number', function (?string $typed): void {
    expect(PhoneNumber::toE164($typed, 'EG'))->toBeNull();
})->with([
    'words' => 'call me tomorrow',
    'too short' => '123',
    'too long' => '010123456789012345',
    'empty' => '',
    'blank' => '   ',
    'missing' => null,
]);
