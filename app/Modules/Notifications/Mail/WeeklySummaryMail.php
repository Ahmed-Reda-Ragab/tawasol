<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Enums\Locale;
use App\Modules\Notifications\DTOs\WeeklySummary;
use App\Modules\Notifications\Services\WeeklySummaries;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The weekly summary email, in the owner's language. Only figures, no visitor or lead details.
 * Sent by the SendDelivery job, never queued itself.
 */
final class WeeklySummaryMail extends Mailable
{
    public function __construct(
        public readonly WeeklySummary $summary,
        public readonly string $workspaceName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->line('subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'notifications.mail.weekly-summary',
            with: [
                'heading' => $this->line('heading'),
                'details' => [
                    ['label' => $this->line('workspace'), 'value' => $this->workspaceName, 'ltr' => false],
                    ...array_map(
                        static fn (array $row): array => [...$row, 'ltr' => false],
                        app(WeeklySummaries::class)->rows($this->summary, $this->language()),
                    ),
                ],
                'tip' => $this->line('tips.'.$this->summary->tip),
                'action' => $this->line('open'),
                'dashboardUrl' => route('dashboard'),
                'reason' => $this->line('reason'),
            ],
        );
    }

    private function line(string $key): string
    {
        return __('notifications.weekly_summary.'.$key, [], $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
