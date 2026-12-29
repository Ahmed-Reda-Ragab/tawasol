<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Mail;

use App\Enums\Locale;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirms the owner asked to delete their workspace (P3-13): its websites are
 * offline, when it will be deleted, and how to keep it until then. In the owner's
 * language; also the warning when someone else used their password.
 */
final class WorkspaceDeletionRequestedMail extends Mailable
{
    public function __construct(
        public readonly string $workspaceName,
        public readonly CarbonImmutable $purgeAfter,
        public readonly bool $deletesAccount,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('data.mail.deletion_requested.subject'));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('data.mail.deletion_requested.heading'),
                'paragraphs' => array_values(array_filter([
                    __('data.mail.deletion_requested.intro', ['workspace' => $this->workspaceName]),
                    __('data.mail.deletion_requested.when', ['date' => $format->date($this->purgeAfter)]),
                    $this->deletesAccount ? __('data.mail.deletion_requested.account') : null,
                    __('data.mail.deletion_requested.keep'),
                    __('data.mail.deletion_requested.not_you'),
                ])),
                'action' => __('data.mail.deletion_requested.action'),
                'actionUrl' => route('settings.account').'#workspace-deletion',
            ],
        );
    }
}
