<?php

declare(strict_types=1);

namespace App\Modules\Billing\Mail;

use App\Enums\Locale;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Reminds the owner that their prepaid period ends soon (S16-03), config billing.reminder_days
 * before the end (7 days and 1 day), with the way to renew. In the owner's language.
 */
final class PeriodEndingMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $plan,
        public readonly CarbonImmutable $endsAt,
        public readonly int $days,
        public readonly int $graceDays,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans_choice('billing.mail.period_ending.subject', $this->days, ['days' => $this->days]));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);
        $plan = app(PlanCatalog::class)->name($this->plan);

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('billing.mail.period_ending.heading', ['plan' => $plan]),
                'paragraphs' => [
                    trans_choice('billing.mail.period_ending.intro', $this->days, ['plan' => $plan, 'days' => $this->days, 'date' => $format->date($this->endsAt)]),
                    __('billing.mail.period_ending.after', ['days' => $this->graceDays]),
                ],
                'action' => __('billing.mail.period_ending.action'),
                'actionUrl' => route('billing.plans.index'),
            ],
        );
    }
}
