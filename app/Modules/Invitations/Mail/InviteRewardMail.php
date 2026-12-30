<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells an owner they got free plan days, for inviting a colleague or for joining through one,
 * and whether the days are in use now or kept. In the owner's language.
 */
final class InviteRewardMail extends Mailable implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public readonly int $days,
        public readonly bool $forInviting,
        public readonly bool $inUse,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('invites.mail.subject', ['days' => $this->days]));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('invites.mail.heading', ['days' => $this->days]),
                'paragraphs' => [
                    __($this->forInviting ? 'invites.mail.for_inviting' : 'invites.mail.for_joining'),
                    __($this->inUse ? 'invites.mail.in_use' : 'invites.mail.kept'),
                ],
                'action' => __('invites.mail.action'),
                'actionUrl' => route('invites.index'),
            ],
        );
    }
}
