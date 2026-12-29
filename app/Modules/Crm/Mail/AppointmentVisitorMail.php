<?php

declare(strict_types=1);

namespace App\Modules\Crm\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The email to a visitor about their appointment request (P3-16), in the visitor's
 * language: the confirmed time with a calendar file (AppointmentCalendar), or another time
 * the owner proposes. Built from plain text by AppointmentMessages, so the queued payload
 * holds no model and the email never needs a workspace to render. Text is escaped in the view.
 */
final class AppointmentVisitorMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $paragraphs
     * @param  string|null  $calendar  the .ics file of a confirmed appointment
     */
    public function __construct(
        public readonly string $subjectLine,
        public readonly string $heading,
        public readonly array $paragraphs,
        public readonly string $signature,
        public readonly ?string $calendar = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'appointments.mail.visitor',
            with: [
                'heading' => $this->heading,
                'paragraphs' => $this->paragraphs,
                'signature' => $this->signature,
            ],
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->calendar === null) {
            return [];
        }

        $calendar = $this->calendar;

        return [
            Attachment::fromData(static fn (): string => $calendar, 'appointment.ics')
                ->withMime('text/calendar; charset=utf-8; method=PUBLISH'),
        ];
    }
}
