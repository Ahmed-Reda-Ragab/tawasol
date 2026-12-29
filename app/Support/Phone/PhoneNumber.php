<?php

declare(strict_types=1);

namespace App\Support\Phone;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

/**
 * Reads a phone number the way visitors type it and gives its E.164 form
 * (+201012345678), the key the CRM matches contacts by (plan §6.2).
 *
 * A number without a country code is read in the default region: the CRM
 * passes config('crm.phone_region'), Egypt until the workspace country is
 * decided (D8). Arabic-Indic digits (٠١٢…) and Eastern Arabic-Indic digits
 * (۰۱۲…) count as Western digits.
 */
final class PhoneNumber
{
    private const array WESTERN_DIGITS = [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
    ];

    /**
     * The number in E.164, or null when it is empty or not a valid phone number.
     *
     * @param  string  $defaultRegion  ISO 3166-1 alpha-2 code, e.g. "EG"
     */
    public static function toE164(?string $input, string $defaultRegion): ?string
    {
        $number = trim(strtr((string) $input, self::WESTERN_DIGITS));

        if ($number === '') {
            return null;
        }

        $phoneNumbers = PhoneNumberUtil::getInstance();

        try {
            $parsed = $phoneNumbers->parse($number, strtoupper($defaultRegion));
        } catch (NumberParseException) {
            return null;
        }

        return $phoneNumbers->isValidNumber($parsed) ? $phoneNumbers->format($parsed, PhoneNumberFormat::E164) : null;
    }

    /**
     * The number spaced for reading (+20 10 12345678), or null when it is not a valid number.
     *
     * @param  string  $defaultRegion  ISO 3166-1 alpha-2 code, e.g. "EG"
     */
    public static function forDisplay(?string $input, string $defaultRegion): ?string
    {
        $e164 = self::toE164($input, $defaultRegion);

        if ($e164 === null) {
            return null;
        }

        $phoneNumbers = PhoneNumberUtil::getInstance();

        return $phoneNumbers->format($phoneNumbers->parse($e164), PhoneNumberFormat::INTERNATIONAL);
    }
}
