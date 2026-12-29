<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Enums\Locale;
use App\Modules\Crm\Mail\AppointmentVisitorMail;
use App\Modules\Crm\Models\Appointment;
use App\Modules\Profile\Contracts\ProfileCollections;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;

/**
 * What the visitor is told when the owner confirms their appointment or proposes another
 * time (P3-16), always in the visitor's language: the text of a pre-filled WhatsApp chat
 * (wa.me, free, no API), or an email, with a calendar file for a confirmation.
 *
 * The business is named by the website the request came from, else the workspace; the
 * place is the owner's first location, when the profile has one.
 */
final class AppointmentMessages
{
    public const string CONFIRMED = 'confirmed';

    public const string PROPOSED = 'proposed';

    public function __construct(
        private readonly AppointmentCalendar $calendar,
        private readonly WebsiteDirectory $websites,
        private readonly ProfileCollections $collections,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * A wa.me chat with the visitor, the message already written; null without a number
     * WhatsApp can read.
     *
     * @param  string  $kind  self::CONFIRMED or self::PROPOSED
     */
    public function whatsappLink(Appointment $appointment, string $kind, CarbonImmutable $time): ?string
    {
        $locale = $this->visitorLocale($appointment);
        $location = $kind === self::CONFIRMED ? $this->location($locale) : null;
        $text = implode("\n", array_filter([
            $this->greeting($appointment, $locale),
            $this->sentence($appointment, $kind, $time, $locale),
            $location !== null ? __('appointments.visitor.where', ['location' => $location], $locale->value) : null,
            __('appointments.visitor.reply_whatsapp', [], $locale->value),
        ]));

        return ContactLinks::whatsappText($appointment->contact->phone_e164, $text);
    }

    /**
     * The email for the visitor, or null without an address.
     *
     * @param  string  $kind  self::CONFIRMED or self::PROPOSED
     */
    public function mail(Appointment $appointment, string $kind, CarbonImmutable $time): ?AppointmentVisitorMail
    {
        if (ContactLinks::email($appointment->contact->email) === null) {
            return null;
        }

        $locale = $this->visitorLocale($appointment);
        $business = $this->business($appointment);
        $location = $kind === self::CONFIRMED ? $this->location($locale) : null;
        $line = static fn (string $key, array $replace = []): string => (string) __('appointments.visitor.'.$key, $replace, $locale->value);

        return new AppointmentVisitorMail(
            subjectLine: $line($kind.'_subject', ['business' => $business]),
            heading: $line($kind.'_heading'),
            paragraphs: array_values(array_filter([
                $this->greeting($appointment, $locale),
                $this->sentence($appointment, $kind, $time, $locale),
                $location !== null ? $line('where', ['location' => $location]) : null,
                $kind === self::CONFIRMED ? $line('calendar_note') : null,
                $line('reply_email'),
            ])),
            signature: $business,
            calendar: $kind === self::CONFIRMED ? $this->calendar->event(
                uid: $appointment->id.'@'.(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'tawasol'),
                start: $time,
                durationMinutes: $appointment->duration_minutes ?? Appointment::DEFAULT_DURATION,
                summary: $line('calendar_summary', ['business' => $business]),
                description: $this->sentence($appointment, $kind, $time, $locale),
                location: $location,
                sequence: max(0, (int) now()->diffInSeconds($appointment->created_at ?? now(), true)),
            ) : null,
        );
    }

    /**
     * @param  string  $kind  self::CONFIRMED or self::PROPOSED
     */
    private function sentence(Appointment $appointment, string $kind, CarbonImmutable $time, Locale $locale): string
    {
        return (string) __('appointments.visitor.'.$kind, [
            'business' => $this->business($appointment),
            'time' => (new LocalizedFormatter($locale, $appointment->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE))->dayAndTime($time),
        ], $locale->value);
    }

    private function greeting(Appointment $appointment, Locale $locale): string
    {
        $name = trim((string) $appointment->contact->name);

        return $name !== ''
            ? (string) __('appointments.visitor.greeting', ['name' => $name], $locale->value)
            : (string) __('appointments.visitor.greeting_unnamed', [], $locale->value);
    }

    private function business(Appointment $appointment): string
    {
        $website = $appointment->website_id !== null ? ($this->websites->names([$appointment->website_id])[$appointment->website_id] ?? null) : null;

        return $website ?? $this->current->require()->name;
    }

    private function location(Locale $locale): ?string
    {
        $first = $this->collections->locations($locale, null, 1)[0] ?? null;

        if ($first === null) {
            return null;
        }

        return implode(' – ', array_filter([$first->name, $first->address], static fn (?string $part): bool => $part !== null && trim($part) !== ''));
    }

    private function visitorLocale(Appointment $appointment): Locale
    {
        return Locale::tryFrom((string) $appointment->locale) ?? Locale::tryFrom((string) $appointment->contact->locale) ?? Locale::default();
    }
}
