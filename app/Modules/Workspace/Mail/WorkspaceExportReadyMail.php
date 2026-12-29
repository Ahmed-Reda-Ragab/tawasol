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
 * Tells the owner their workspace export is ready (P3-13), with the signed
 * download link and until when it works. Sent by BuildWorkspaceExport in the
 * owner's language.
 */
final class WorkspaceExportReadyMail extends Mailable
{
    public function __construct(
        public readonly string $workspaceName,
        public readonly string $downloadUrl,
        public readonly CarbonImmutable $expiresAt,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('data.mail.export.subject'));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter(Locale::tryFrom((string) $this->locale) ?? Locale::current(), $this->timezone);

        return new Content(
            markdown: 'settings.mail.notice',
            with: [
                'heading' => __('data.mail.export.heading'),
                'paragraphs' => [
                    __('data.mail.export.intro', ['workspace' => $this->workspaceName]),
                    __('data.mail.export.expires', ['time' => $format->dateTime($this->expiresAt)]),
                    __('data.mail.export.care'),
                ],
                'action' => __('data.mail.export.action'),
                'actionUrl' => $this->downloadUrl,
            ],
        );
    }
}
