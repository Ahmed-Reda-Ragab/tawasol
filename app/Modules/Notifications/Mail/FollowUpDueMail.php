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
 * The follow-up reminder email (P3-05), in the owner's language: the contact in the
 * subject, then the follow-up time, the lead's status and the contact details, and a
 * button to the lead. Contact text only goes through <x-mail::details>, which escapes
 * it. Sent by the SendDelivery job, never queued itself.
 */
final class FollowUpDueMail extends Mailable
{
    public function __construct(
        public readonly LeadSummary $lead,
        public readonly ?string $websiteName,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->line('subject', [
                'name' => Str::limit((string) preg_replace('/\s+/u', ' ', $this->contactName()), 60),
            ]),
        );
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter($this->language(), $this->timezone);

        return new Content(
            markdown: 'notifications.mail.follow-up-due',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro'),
                'details' => $this->rows([
                    [$this->line('due'), $this->lead->nextFollowUpAt !== null ? $format->dateTime($this->lead->nextFollowUpAt) : null, false],
                    [$this->line('status'), $this->statusLabel(), false],
                    [__('notifications.new_lead.name', [], $this->language()->value), $this->contactName(), false],
                    [__('notifications.new_lead.phone', [], $this->language()->value), $this->lead->phone ?? $this->lead->phoneE164, true],
                    [__('notifications.new_lead.email', [], $this->language()->value), $this->lead->email, true],
                    [__('notifications.new_lead.website', [], $this->language()->value), $this->websiteName, false],
                ]),
                'action' => __('notifications.new_lead.open', [], $this->language()->value),
                'leadUrl' => route('leads.show', $this->lead->id),
                'reason' => $this->line('reason'),
            ],
        );
    }

    /**
     * Rows for <x-mail::details>, without the empty ones.
     *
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

    private function statusLabel(): ?string
    {
        $key = 'crm.statuses.'.$this->lead->status;

        return Lang::has($key, $this->language()->value) ? __($key, [], $this->language()->value) : null;
    }

    private function contactName(): string
    {
        return filled($this->lead->contactName) ? (string) $this->lead->contactName : __('notifications.new_lead.visitor', [], $this->language()->value);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.follow_up_due.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
