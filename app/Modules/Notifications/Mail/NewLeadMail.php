<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * The new-lead email (P1-14, plan §8.3), in the owner's language: the form type
 * and the contact in the subject, then the contact details, the answers with
 * the labels the visitor saw and a button to the lead.
 *
 * Visitor text only ever goes through <x-mail::details>, which escapes it and
 * keeps it out of Markdown, so it cannot add links or formatting. Long answers
 * are cut to a preview (plan §8.3). Sent by the SendDelivery job, never queued itself.
 */
final class NewLeadMail extends Mailable
{
    /**
     * The answers shown in the contact block instead of the answers list.
     *
     * @var list<string>
     */
    private const array CONTACT_KEYS = ['name', 'email', 'phone'];

    private const int MAX_ANSWER_LENGTH = 500;

    public function __construct(
        public readonly LeadSummary $lead,
        public readonly ?string $websiteName,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->line('subject', [
                'type' => $this->formTypeLabel(),
                'name' => Str::limit((string) preg_replace('/\s+/u', ' ', $this->contactName()), 60),
            ]),
        );
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter($this->language(), $this->timezone);

        return new Content(
            markdown: 'notifications.mail.new-lead',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro'),
                'summary' => $this->rows([
                    [$this->line('form'), $this->formTypeLabel(), false],
                    [$this->line('website'), $this->websiteName, false],
                    [$this->line('received'), $format->dateTime($this->lead->createdAt), false],
                ]),
                'contactTitle' => $this->line('contact'),
                'contact' => $this->rows([
                    [$this->line('name'), $this->lead->contactName, false],
                    [$this->line('email'), $this->lead->email, true],
                    [$this->line('phone'), $this->lead->phone ?? $this->lead->phoneE164, true],
                ]),
                'answersTitle' => $this->line('answers'),
                'answers' => $this->answers(),
                'action' => $this->line('open'),
                'leadUrl' => route('leads.show', $this->lead->id),
                'reason' => $this->line('reason'),
            ],
        );
    }

    /**
     * The answers other than the contact details, with their stored labels;
     * the message alone for a lead without answers.
     *
     * @return list<array{label: string, value: string, ltr: bool}>
     */
    private function answers(): array
    {
        $rows = [];

        foreach ($this->lead->answers as $answer) {
            if (! in_array($answer['key'], self::CONTACT_KEYS, true)) {
                $rows[] = [$answer['label'] !== '' ? $answer['label'] : Str::headline($answer['key']), $this->answerText($answer['value']), false];
            }
        }

        if ($this->lead->answers === [] && filled($this->lead->message)) {
            $rows[] = [$this->line('message'), Str::limit((string) $this->lead->message, self::MAX_ANSWER_LENGTH), false];
        }

        return $this->rows($rows);
    }

    /**
     * @param  string|int|float|bool|list<string>|null  $value
     */
    private function answerText(string|int|float|bool|array|null $value): ?string
    {
        $text = match (true) {
            is_bool($value) => $this->line($value ? 'yes' : 'no'),
            is_array($value) => implode($this->line('separator'), $value),
            $value === null => null,
            default => (string) $value,
        };

        return $text === null || trim($text) === '' ? null : Str::limit($text, self::MAX_ANSWER_LENGTH);
    }

    /**
     * Rows for <x-mail::details>, without the empty ones.
     *
     * @param  list<array{0: string, 1: string|null, 2: bool}>  $rows  label, value, whether the value reads left to right (emails, phone numbers)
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

    private function formTypeLabel(): string
    {
        $key = 'crm.form_types.'.$this->lead->formType;

        return $this->lead->formType !== null && Lang::has($key, $this->language()->value)
            ? __($key, [], $this->language()->value)
            : $this->line('lead');
    }

    private function contactName(): string
    {
        return filled($this->lead->contactName) ? (string) $this->lead->contactName : $this->line('visitor');
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.new_lead.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
