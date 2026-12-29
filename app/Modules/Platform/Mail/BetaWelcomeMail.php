<?php

declare(strict_types=1);

namespace App\Modules\Platform\Mail;

use App\Enums\Locale;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The welcome email of a new beta account (P2-16), in the owner's language, sent once after
 * sign-up (SendBetaWelcome): what the beta gives them and until when, the first steps, and
 * where the feedback button is. Queued.
 */
final class BetaWelcomeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  CarbonInterface|null  $proUntil  the last day of the beta plan, at midnight UTC; null: no end date yet
     */
    public function __construct(public readonly ?CarbonInterface $proUntil = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->line('subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'beta.mail.welcome',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro'),
                'plan' => $this->proUntil === null
                    ? $this->line('plan')
                    : $this->line('plan_until', ['date' => (new LocalizedFormatter($this->language(), 'UTC'))->date($this->proUntil)]),
                'stepsTitle' => $this->line('steps_title'),
                'steps' => [$this->line('steps.profile'), $this->line('steps.website'), $this->line('steps.publish')],
                'feedback' => $this->line('feedback'),
                'action' => $this->line('action'),
                'dashboardUrl' => route('dashboard'),
            ],
        );
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('beta.mail.welcome.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
