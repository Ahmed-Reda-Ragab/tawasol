<?php

declare(strict_types=1);

namespace App\Modules\Billing\Mail;

use App\Modules\Billing\Services\PlanCatalog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the owner their subscription or trial ended (S16-03) and which plan the workspace is
 * on now; their websites and leads are kept, and they can subscribe again. In the owner's language.
 */
final class SubscriptionExpiredMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $plan,
        public readonly string $fallbackPlan,
        public readonly bool $wasTrial,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __($this->wasTrial ? 'billing.mail.expired.trial_subject' : 'billing.mail.expired.subject'));
    }

    public function content(): Content
    {
        $plans = app(PlanCatalog::class);
        $replace = ['plan' => $plans->name($this->plan), 'fallback' => $plans->name($this->fallbackPlan)];

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __($this->wasTrial ? 'billing.mail.expired.trial_heading' : 'billing.mail.expired.heading', $replace),
                'paragraphs' => [
                    __($this->wasTrial ? 'billing.mail.expired.trial_intro' : 'billing.mail.expired.intro', $replace),
                    __('billing.mail.expired.safe'),
                ],
                'action' => __('billing.mail.expired.action'),
                'actionUrl' => route('billing.plans.index'),
            ],
        );
    }
}
