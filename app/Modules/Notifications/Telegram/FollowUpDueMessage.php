<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Support\Facades\Lang;

/**
 * The follow-up reminder in Telegram (P3-05): short, in the owner's language, then a
 * link to the lead. With "hide contact details" on, the phone and email are left out.
 * Contact text is escaped and kept to one short line.
 */
final readonly class FollowUpDueMessage
{
    public function __construct(
        private LeadSummary $lead,
        private Locale $locale,
        private string $timezone,
        private bool $hideContactDetails,
    ) {}

    public function html(): string
    {
        $format = new LocalizedFormatter($this->locale, $this->timezone);

        $lines = [
            TelegramHtml::bold(TelegramHtml::escape($this->line('telegram.follow_up_due.title'))),
            $this->row('new_lead.name', filled($this->lead->contactName) ? $this->lead->contactName : $this->line('new_lead.visitor')),
        ];

        if ($this->hideContactDetails) {
            $lines[] = TelegramHtml::escape($this->line('telegram.new_lead.contact_hidden'));
        } else {
            $lines[] = $this->row('new_lead.phone', $this->lead->phone ?? $this->lead->phoneE164);
            $lines[] = $this->row('new_lead.email', $this->lead->email);
        }

        $lines[] = $this->row('follow_up_due.status', $this->statusLabel());
        $lines[] = $this->row('follow_up_due.due', $this->lead->nextFollowUpAt !== null ? $format->dateTime($this->lead->nextFollowUpAt) : null);
        $lines[] = '';
        $lines[] = TelegramHtml::link(route('leads.show', $this->lead->id), TelegramHtml::escape($this->line('new_lead.open')));

        return implode("\n", array_filter($lines, static fn (?string $line): bool => $line !== null));
    }

    private function row(string $labelKey, ?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return TelegramHtml::escape($this->line($labelKey)).': '.TelegramHtml::text($value, 100);
    }

    private function statusLabel(): ?string
    {
        $key = 'crm.statuses.'.$this->lead->status;

        return Lang::has($key, $this->locale->value) ? __($key, [], $this->locale->value) : null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.'.$key, $replace, $this->locale->value);
    }
}
