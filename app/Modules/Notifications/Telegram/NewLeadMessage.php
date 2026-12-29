<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Telegram;

use App\Enums\Locale;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Support\Facades\Lang;

/**
 * The new-lead Telegram message (P1-17, plan §8.3): short, in the owner's
 * language, one fact per line, then a link to the lead. With "hide contact
 * details" on, the phone and email are left out.
 *
 * Every piece of visitor or owner text is escaped and kept to one short line,
 * so it cannot add formatting, links or lines of its own. Full answers stay in
 * the dashboard; the message shows a short preview at most.
 */
final readonly class NewLeadMessage
{
    private const int MESSAGE_PREVIEW_LENGTH = 200;

    public function __construct(
        private LeadSummary $lead,
        private ?string $websiteName,
        private Locale $locale,
        private string $timezone,
        private bool $hideContactDetails,
    ) {}

    public function html(): string
    {
        $format = new LocalizedFormatter($this->locale, $this->timezone);
        $formType = $this->formTypeLabel();

        $lines = [
            TelegramHtml::bold(TelegramHtml::escape($formType !== null
                ? $this->line('telegram.new_lead.title', ['type' => $formType])
                : $this->line('new_lead.heading'))),
            $this->row('new_lead.website', $this->websiteName),
            $this->row('new_lead.name', filled($this->lead->contactName) ? $this->lead->contactName : $this->line('new_lead.visitor')),
        ];

        if ($this->hideContactDetails) {
            $lines[] = TelegramHtml::escape($this->line('telegram.new_lead.contact_hidden'));
        } else {
            $lines[] = $this->row('new_lead.phone', $this->lead->phone ?? $this->lead->phoneE164);
            $lines[] = $this->row('new_lead.email', $this->lead->email);
        }

        $lines[] = $this->row('new_lead.message', $this->lead->message, self::MESSAGE_PREVIEW_LENGTH);
        $lines[] = $this->row('new_lead.received', $format->dateTime($this->lead->createdAt));
        $lines[] = '';
        $lines[] = TelegramHtml::link(route('leads.show', $this->lead->id), TelegramHtml::escape($this->line('new_lead.open')));

        return implode("\n", array_filter($lines, static fn (?string $line): bool => $line !== null));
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

    private function formTypeLabel(): ?string
    {
        $key = 'crm.form_types.'.$this->lead->formType;

        return $this->lead->formType !== null && Lang::has($key, $this->locale->value)
            ? __($key, [], $this->locale->value)
            : null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.'.$key, $replace, $this->locale->value);
    }
}
