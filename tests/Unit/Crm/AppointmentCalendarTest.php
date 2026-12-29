<?php

declare(strict_types=1);

use App\Modules\Crm\Services\AppointmentCalendar;
use Carbon\CarbonImmutable;

it('writes one confirmed event in UTC with CRLF line endings', function (): void {
    $ics = (new AppointmentCalendar)->event(
        uid: '01JAPPOINTMENT000000000000@tawasol.test',
        start: CarbonImmutable::parse('2027-01-09 17:30', 'Africa/Cairo'),
        durationMinutes: 45,
        summary: 'Appointment: Nour Clinic',
        description: 'See you then.',
        location: null,
        sequence: 3,
        stamp: CarbonImmutable::parse('2027-01-04 08:00', 'UTC'),
    );

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")
        ->toEndWith("END:VEVENT\r\nEND:VCALENDAR\r\n")
        ->toContain("\r\nDTSTART:20270109T153000Z\r\n")
        ->toContain("\r\nDTEND:20270109T161500Z\r\n")
        ->toContain("\r\nDTSTAMP:20270104T080000Z\r\n")
        ->toContain("\r\nSEQUENCE:3\r\n")
        ->toContain("\r\nSTATUS:CONFIRMED\r\n")
        ->not->toContain('LOCATION')
        ->and(preg_match("/(?<!\r)\n/", $ics))->toBe(0);
});

it('escapes backslashes, semicolons, commas and line breaks in text', function (): void {
    expect(AppointmentCalendar::escape("Room 2, floor 3; ring\\knock\r\nThanks"))
        ->toBe('Room 2\\, floor 3\\; ring\\\\knock\\nThanks');
});

it('folds long lines at 75 octets without splitting a character', function (): void {
    $line = 'LOCATION:'.str_repeat('عيادة ', 30);
    $folded = AppointmentCalendar::fold($line);
    $parts = explode("\r\n ", $folded);

    expect(count($parts))->toBeGreaterThan(1)
        ->and(implode('', $parts))->toBe($line)
        ->and(strlen($parts[0]))->toBeLessThanOrEqual(75);

    foreach ($parts as $part) {
        expect(mb_check_encoding($part, 'UTF-8'))->toBeTrue()
            ->and(strlen($part))->toBeLessThanOrEqual(75);
    }
});
