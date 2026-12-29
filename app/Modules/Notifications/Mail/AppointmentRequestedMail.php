<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Modules\Notifications\Services\RequestedTime;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * The appointment-request email (P3-16, plan §8.2), in the owner's language: the visitor's
 * name and the requested time in the subject, then the request, the contact details and
 * the other answers, and a button to the appointment.
 *
 * A website that handles health information (sensitive) gets only the name and the
 * requested time (plan §13): no phone, email, service, note or answers. Visitor text only
 * goes through <x-mail::details>, which escapes it. Sent by the SendDelivery job.
 */
final class AppointmentRequestedMail extends Mailable
{
    /**
     * The answers shown elsewhere in the email, or never.
     *
     * @var list<string>
     */
    private const array SHOWN_KEYS = ['name', 'email', 'phone', 'preferred_day', 'time_preference', 'preferred_time', 'notes'];

    private const int MAX_ANSWER_LENGTH = 500;

    public function __construct(
        public readonly AppointmentSummary $appointment,
        public readonly ?string $websiteName,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->line('subject', [
                'name' => Str::limit((string) preg_replace('/\s+/u', ' ', $this->contactName()), 60),
                'time' => $this->requested(),
            ]),
        );
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter($this->language(), $this->timezone);
        $sensitive = $this->appointment->sensitive;

        return new Content(
            markdown: 'notifications.mail.appointment-requested',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro'),
                'summary' => $this->rows([
                    [$this->line('requested'), $this->requested(), false],
                    [$this->line('website'), $this->websiteName, false],
                    [$this->line('received'), $format->dateTime($this->appointment->createdAt), false],
                ]),
                'contactTitle' => $this->line('contact'),
                'contact' => $this->rows([
                    [$this->line('name'), $this->contactName(), false],
                    [$this->line('phone'), $sensitive ? null : ($this->appointment->phone ?? $this->appointment->phoneE164), true],
                    [$this->line('email'), $sensitive ? null : $this->appointment->email, true],
                ]),
                'answersTitle' => $this->line('answers'),
                'answers' => $sensitive ? [] : $this->answers(),
                'private' => $sensitive ? $this->line('private') : null,
                'action' => $this->line('open'),
                'appointmentUrl' => route('appointments.show', $this->appointment->id),
                'reason' => $this->line('reason'),
            ],
        );
    }

    /**
     * The service, the custom answers and the note.
     *
     * @return list<array{label: string, value: string, ltr: bool}>
     */
    private function answers(): array
    {
        $rows = [];

        foreach ($this->appointment->answers as $answer) {
            if (! in_array($answer['key'], self::SHOWN_KEYS, true)) {
                $value = is_array($answer['value']) ? implode(', ', $answer['value']) : (is_bool($answer['value']) ? null : $answer['value']);
                $rows[] = [$answer['label'] !== '' ? $answer['label'] : Str::headline($answer['key']), $value === null ? null : Str::limit((string) $value, self::MAX_ANSWER_LENGTH), false];
            }
        }

        $rows[] = [$this->line('notes'), $this->appointment->notes !== null ? Str::limit($this->appointment->notes, self::MAX_ANSWER_LENGTH) : null, false];

        return $this->rows($rows);
    }

    /**
     * @param  list<array{0: string, 1: string|null, 2: bool}>  $rows  label, value, whether the value reads left to right
     * @return list<array{label: string, value: string, ltr: bool}>
     */
    private function rows(array $rows): array
    {
        $kept = [];

        foreach ($rows as [$label, $value, $ltr]) {
            if ($value !== null && trim($value) !== '') {
                $kept[] = ['label' => $label, 'value' => $value, 'ltr' => $ltr];
            }
        }

        return $kept;
    }

    private function requested(): string
    {
        return RequestedTime::text($this->appointment, $this->language(), $this->timezone);
    }

    private function contactName(): string
    {
        return filled($this->appointment->contactName) ? (string) $this->appointment->contactName : $this->line('visitor');
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.appointment_requested.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
