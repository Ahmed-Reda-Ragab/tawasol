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
 * Tells the owner their subscription was not renewed and the grace period started (S16-03):
 * they keep their plan until the date shown, what happens then (the plan it falls back to,
 * the websites that would be unpublished, nothing deleted, leads still arrive), and how to
 * renew or choose which websites stay published. In the owner's language.
 */
final class GraceStartedMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $plan,
        public readonly string $fallbackPlan,
        public readonly CarbonImmutable $graceEndsAt,
        public readonly int $websitesOverLimit,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('billing.mail.grace_started.subject'));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);
        $plans = app(PlanCatalog::class);
        $replace = ['plan' => $plans->name($this->plan), 'fallback' => $plans->name($this->fallbackPlan), 'date' => $format->date($this->graceEndsAt)];

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('billing.mail.grace_started.heading'),
                'paragraphs' => array_values(array_filter([
                    __('billing.mail.grace_started.intro', $replace),
                    __('billing.mail.grace_started.then', $replace),
                    $this->websitesOverLimit > 0 ? trans_choice('billing.mail.grace_started.websites', $this->websitesOverLimit, ['count' => $this->websitesOverLimit]) : null,
                    __('billing.mail.grace_started.safe'),
                ])),
                'action' => __('billing.mail.grace_started.action'),
                'actionUrl' => route('billing.plans.index'),
            ],
        );
    }
}
