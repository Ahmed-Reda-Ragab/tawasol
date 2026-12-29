<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Support\Localization\LocalizedFormatter;

/**
 * What an appointment request asked for, in the recipient's language, for the alerts:
 * "Saturday, January 2, 2027 · Morning" or "… · 5:30 PM".
 */
final class RequestedTime
{
    public static function text(AppointmentSummary $appointment, Locale $locale, string $timezone): string
    {
        $format = new LocalizedFormatter($locale, $timezone);
        $parts = [$format->calendarDay($appointment->preferredDate)];

        if ($appointment->preferredTime !== null) {
            $parts[] = $format->timeOfDay($appointment->preferredTime);
        } elseif ($appointment->timePreference !== null) {
            $parts[] = (string) __('forms.options.time_preference.'.$appointment->timePreference, [], $locale->value);
        }

        return implode(' · ', $parts);
    }
}
