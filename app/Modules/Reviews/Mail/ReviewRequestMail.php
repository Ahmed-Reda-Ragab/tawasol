<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Asks a client for a review, in their language. Plain text only, so the queued mail needs no
 * workspace; encrypted in the queue, because it holds the link.
 */
final class ReviewRequestMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $subjectLine,
        public readonly string $greeting,
        public readonly string $ask,
        public readonly string $action,
        public readonly string $url,
        public readonly string $note,
        public readonly string $signature,
        public readonly string $direction,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(markdown: 'reviews.mail.request');
    }
}
