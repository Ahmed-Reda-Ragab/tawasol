<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use InvalidArgumentException;

/**
 * What a visitor asked for in an appointment request (plan §7.3, P3-16), handed to the CRM
 * with the IntakeSubmission: the preferred day (Y-m-d, already checked against the owner's
 * working hours), the time preference (morning, afternoon, evening or specific) with the
 * specific time (H:i) when one was given, the visitor's note (stored encrypted, never put in
 * an alert of a sensitive website), the website's time zone, and whether the website handles
 * health information (sensitive).
 */
final readonly class IntakeAppointment
{
    /** The time preferences a request may carry. */
    public const array TIME_PREFERENCES = ['morning', 'afternoon', 'evening', 'specific'];

    /**
     * @throws InvalidArgumentException for a malformed day, time preference, time or time zone
     */
    public function __construct(
        public string $preferredDate,
        public ?string $timePreference,
        public ?string $preferredTime,
        public ?string $notes,
        public string $timezone,
        public bool $sensitive = false,
    ) {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $preferredDate) !== 1 || ! checkdate((int) substr($preferredDate, 5, 2), (int) substr($preferredDate, 8, 2), (int) substr($preferredDate, 0, 4))) {
            throw new InvalidArgumentException("Invalid preferred date [{$preferredDate}].");
        }

        if ($timePreference !== null && ! in_array($timePreference, self::TIME_PREFERENCES, true)) {
            throw new InvalidArgumentException("Unknown time preference [{$timePreference}].");
        }

        if ($preferredTime !== null && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $preferredTime) !== 1) {
            throw new InvalidArgumentException("Invalid preferred time [{$preferredTime}].");
        }

        if (! in_array($timezone, timezone_identifiers_list(), true)) {
            throw new InvalidArgumentException("Unknown time zone [{$timezone}].");
        }
    }
}
