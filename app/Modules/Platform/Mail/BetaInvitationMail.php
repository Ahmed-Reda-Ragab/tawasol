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
 * The beta invitation a waitlist approval sends (P2-16), in the language the person joined
 * the waitlist in: a signed, single-use link to the sign-up page and the day it stops
 * working. Queued. The person's own text is never printed, so it cannot add Markdown.
 */
final class BetaInvitationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $link,
        public readonly CarbonInterface $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->line('subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'beta.mail.invitation',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro'),
                'expires' => $this->line('expires', ['date' => (new LocalizedFormatter($this->language()))->date($this->expiresAt)]),
                'action' => $this->line('action'),
                'link' => $this->link,
                'ignore' => $this->line('ignore'),
            ],
        );
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('beta.mail.invitation.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
