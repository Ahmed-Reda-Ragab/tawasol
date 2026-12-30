<?php

declare(strict_types=1);

namespace App\Modules\Billing\Mail;

use App\Enums\Locale;
use App\Modules\Billing\Services\Discounts;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a beta owner the beta has ended and what their founder offer is (P4-14,
 * billing:migrate-beta): the plan kept free until a date (when the migration started a
 * subscription), then the percent off every payment until the discount ends, and the
 * launch discount instead while that is bigger. In the owner's language.
 */
final class FounderDiscountMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $plan,
        public readonly int $percent,
        public readonly CarbonImmutable $discountEndsAt,
        public readonly ?CarbonImmutable $freeUntil,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('billing.mail.founder.subject'));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);
        $replace = [
            'plan' => app(PlanCatalog::class)->name($this->plan),
            'percent' => $format->number($this->percent),
            'until' => $format->date($this->discountEndsAt),
            'date' => $this->freeUntil !== null ? $format->date($this->freeUntil) : '',
        ];

        $launch = app(Discounts::class)->launchPercent();

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('billing.mail.founder.heading'),
                'paragraphs' => array_values(array_filter([
                    __('billing.mail.founder.intro'),
                    $this->freeUntil !== null ? __('billing.mail.founder.free_until', $replace) : null,
                    __($this->freeUntil !== null ? 'billing.mail.founder.discount_after' : 'billing.mail.founder.discount', $replace),
                    $launch !== null && $launch > $this->percent ? __('billing.mail.founder.best', ['percent' => $format->number($launch)]) : null,
                    __('billing.mail.founder.safe'),
                ])),
                'action' => __('billing.mail.founder.action'),
                'actionUrl' => route('billing.plans.index'),
            ],
        );
    }
}
