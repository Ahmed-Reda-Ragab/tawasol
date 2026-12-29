<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the former owner their workspace was deleted at the end of the grace
 * period (P3-13), and their account too when it was their last workspace. Sent
 * after the purge, to the address the account had, in its language.
 */
final class WorkspacePurgedMail extends Mailable
{
    public function __construct(
        public readonly string $workspaceName,
        public readonly bool $accountDeleted,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('data.mail.purged.subject'));
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('data.mail.purged.heading'),
                'paragraphs' => array_values(array_filter([
                    __('data.mail.purged.intro', ['workspace' => $this->workspaceName]),
                    $this->accountDeleted ? __('data.mail.purged.account') : null,
                    __('data.mail.purged.thanks'),
                ])),
                'action' => null,
                'actionUrl' => null,
            ],
        );
    }
}
