<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * The calendar file sent with a confirmed appointment (P3-16): one VEVENT in an iCalendar
 * object (RFC 5545). Times are written in UTC (…Z), so no VTIMEZONE is needed and every
 * calendar shows the visitor the right local time. Text is escaped (backslash, semicolon,
 * comma, line breaks), lines end in CRLF and are folded at 75 octets without splitting a
 * character. The UID stays the same for the appointment, and SEQUENCE grows with every
 * confirmation, so a new time replaces the old event instead of adding one.
 */
final class AppointmentCalendar
{
    private const int MAX_LINE_OCTETS = 75;

    /**
     * @param  string  $uid  stable for the appointment, e.g. "{ulid}@tawasol.app"
     */
    public function event(
        string $uid,
        DateTimeInterface $start,
        int $durationMinutes,
        string $summary,
        string $description,
        ?string $location,
        int $sequence,
        ?DateTimeInterface $stamp = null,
    ): string {
        $start = CarbonImmutable::instance($start)->utc();
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Tawasol//Appointments//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.self::escape($uid),
            'DTSTAMP:'.self::utc($stamp ?? CarbonImmutable::now()),
            'DTSTART:'.self::utc($start),
            'DTEND:'.self::utc($start->addMinutes(max(1, $durationMinutes))),
            'SEQUENCE:'.max(0, $sequence),
            'STATUS:CONFIRMED',
            'SUMMARY:'.self::escape($summary),
            'DESCRIPTION:'.self::escape($description),
        ];

        if ($location !== null && trim($location) !== '') {
            $lines[] = 'LOCATION:'.self::escape($location);
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode('', array_map(static fn (string $line): string => self::fold($line)."\r\n", $lines));
    }

    /**
     * TEXT escaping (RFC 5545 §3.3.11).
     */
    public static function escape(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $text);
    }

    /**
     * A content line folded to 75 octets (RFC 5545 §3.1): CRLF and one space before each
     * continuation, never inside a multi-byte character.
     */
    public static function fold(string $line): string
    {
        $folded = '';
        $current = '';
        $limit = self::MAX_LINE_OCTETS;

        foreach (mb_str_split($line) as $character) {
            if (strlen($current) + strlen($character) > $limit) {
                $folded .= $current."\r\n ";
                $current = '';
                $limit = self::MAX_LINE_OCTETS - 1;
            }

            $current .= $character;
        }

        return $folded.$current;
    }

    private static function utc(DateTimeInterface $moment): string
    {
        return CarbonImmutable::instance($moment)->utc()->format('Ymd\THis\Z');
    }
}
