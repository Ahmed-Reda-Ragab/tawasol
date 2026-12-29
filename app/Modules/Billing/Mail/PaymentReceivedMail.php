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
 * Thanks the owner for a payment (S16-03): the amount, the plan and until when it is paid,
 * the receipt number and a link to the printable receipt. In the owner's language.
 */
final class PaymentReceivedMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly string $paymentId,
        public readonly string $plan,
        public readonly int $amount,
        public readonly string $currency,
        public readonly string $receiptNumber,
        public readonly ?CarbonImmutable $paidUntil,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('billing.mail.payment_received.subject', ['number' => $this->receiptNumber]));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);
        $plan = app(PlanCatalog::class)->name($this->plan);

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('billing.mail.payment_received.heading'),
                'paragraphs' => array_values(array_filter([
                    __('billing.mail.payment_received.intro', ['amount' => $format->money($this->amount, $this->currency), 'plan' => $plan]),
                    $this->paidUntil !== null ? __('billing.mail.payment_received.until', ['date' => $format->date($this->paidUntil)]) : null,
                    __('billing.mail.payment_received.receipt', ['number' => $this->receiptNumber]),
                ])),
                'action' => __('billing.mail.payment_received.action'),
                'actionUrl' => route('billing.payments.receipt', $this->paymentId),
            ],
        );
    }
}
