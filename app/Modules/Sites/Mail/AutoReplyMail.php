<?php

declare(strict_types=1);

namespace App\Modules\Sites\Mail;

use App\Enums\Locale;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/**
 * The auto-reply to a visitor (P3-09), in the visitor's language, from the website's
 * name. The owner's text is plain text: escaped, with its line breaks kept, on one
 * HTML line that Markdown never reads, so it cannot add links or formatting. Sent by
 * the SendAutoReply job, never queued itself.
 */
final class AutoReplyMail extends Mailable
{
    public function __construct(
        public readonly string $websiteName,
        public readonly string $text,
        public readonly ?string $replyToEmail = null,
    ) {}

    public function envelope(): Envelope
    {
        $name = Str::limit((string) preg_replace('/\s+/u', ' ', $this->websiteName), 60);

        return new Envelope(
            from: new Address((string) config('mail.from.address'), $name),
            replyTo: $this->replyToEmail !== null && filter_var($this->replyToEmail, FILTER_VALIDATE_EMAIL) !== false ? [new Address($this->replyToEmail, $name)] : [],
            subject: $this->line('subject', ['website' => $name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'websites.mail.auto-reply',
            with: [
                'heading' => $this->line('heading'),
                'lines' => preg_split('/\R/u', $this->text) ?: [],
                'footer' => $this->line('footer', ['website' => $this->websiteName]),
            ],
        );
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('websites.auto_reply.mail.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
