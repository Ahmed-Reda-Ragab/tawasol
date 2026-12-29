<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Modules\Notifications\Services\RequestedTime;
use App\Support\Localization\LocalizedFormatter;

/**
 * The appointment-request Telegram message (P3-16): short, in the owner's language, one
 * fact per line, then a link to the appointment. With "hide contact details" on, the phone
 * and email are left out. A website that handles health information (sensitive) shows only
 * the visitor's name and the requested time (plan §7.3, §13).
 *
 * Every piece of visitor text is escaped and kept to one short line.
 */
final readonly class AppointmentRequestedMessage
{
    private const int NOTES_PREVIEW_LENGTH = 200;

    public function __construct(
        private AppointmentSummary $appointment,
        private ?string $websiteName,
        private Locale $locale,
        private string $timezone,
        private bool $hideContactDetails,
    ) {}

    public function html(): string
    {
        $format = new LocalizedFormatter($this->locale, $this->timezone);
        $sensitive = $this->appointment->sensitive;

        $lines = [
            TelegramHtml::bold(TelegramHtml::escape($this->line('telegram.appointment_requested.title'))),
            $sensitive ? null : $this->row('appointment_requested.website', $this->websiteName),
            $this->row('appointment_requested.name', filled($this->appointment->contactName) ? $this->appointment->contactName : $this->line('appointment_requested.visitor')),
            $this->row('appointment_requested.requested', RequestedTime::text($this->appointment, $this->locale, $this->timezone)),
        ];

        if ($sensitive) {
            $lines[] = TelegramHtml::escape($this->line('telegram.appointment_requested.private'));
        } else {
            if ($this->hideContactDetails) {
                $lines[] = TelegramHtml::escape($this->line('telegram.new_lead.contact_hidden'));
            } else {
                $lines[] = $this->row('appointment_requested.phone', $this->appointment->phone ?? $this->appointment->phoneE164);
                $lines[] = $this->row('appointment_requested.email', $this->appointment->email);
            }

            $lines[] = $this->row('appointment_requested.service', $this->answer('service'));
            $lines[] = $this->row('appointment_requested.notes', $this->appointment->notes, self::NOTES_PREVIEW_LENGTH);
            $lines[] = $this->row('appointment_requested.received', $format->dateTime($this->appointment->createdAt));
        }

        $lines[] = '';
        $lines[] = TelegramHtml::link(route('appointments.show', $this->appointment->id), TelegramHtml::escape($this->line('appointment_requested.open')));

        return implode("\n", array_filter($lines, static fn (?string $line): bool => $line !== null));
    }

    private function answer(string $key): ?string
    {
        foreach ($this->appointment->answers as $answer) {
            if ($answer['key'] === $key && is_string($answer['value'])) {
                return $answer['value'];
            }
        }

        return null;
    }

    /**
     * "Label: value" with the value escaped on one line; null when there is no value.
     */
    private function row(string $labelKey, ?string $value, int $limit = 100): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return TelegramHtml::escape($this->line($labelKey)).': '.TelegramHtml::text($value, $limit);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.'.$key, $replace, $this->locale->value);
    }
}
