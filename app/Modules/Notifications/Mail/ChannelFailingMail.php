<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Enums\Locale;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Services\DeliveryError;
use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The channel.failing email (P3-10), in the owner's language: which channel keeps
 * failing, since when, its last error (sanitized: no tokens, no emails) and a button
 * to the delivery log. Sent at most once a day per channel by AlertFailingChannel.
 */
final class ChannelFailingMail extends Mailable
{
    public function __construct(
        public readonly NotificationChannel $failingChannel,
        public readonly int $failures,
        public readonly ?string $lastError,
        public readonly ?CarbonInterface $failingSince,
        public readonly string $timezone,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->line('subject', ['channel' => $this->channelLabel()]));
    }

    public function content(): Content
    {
        $format = new LocalizedFormatter($this->language(), $this->timezone);
        $logUrl = route('settings.notifications.deliveries', ['channel' => $this->failingChannel->id, 'status' => 'failed']);

        return new Content(
            markdown: 'notifications.mail.channel-failing',
            with: [
                'heading' => $this->line('heading'),
                'intro' => $this->line('intro', ['count' => (string) $this->failures, 'channel' => $this->channelLabel()]),
                'details' => array_values(array_filter([
                    ['label' => $this->line('channel'), 'value' => $this->channelDescription(), 'ltr' => false],
                    $this->failingSince !== null ? ['label' => $this->line('since'), 'value' => $format->dateTime($this->failingSince), 'ltr' => false] : null,
                    $this->lastError !== null ? ['label' => $this->line('last_error'), 'value' => DeliveryError::sanitize($this->lastError), 'ltr' => true] : null,
                ])),
                'action' => $this->line('open'),
                'logUrl' => $logUrl,
                'reason' => $this->line('reason'),
            ],
        );
    }

    private function channelLabel(): string
    {
        return __('notifications.channels.'.$this->failingChannel->type->value, [], $this->language()->value);
    }

    private function channelDescription(): string
    {
        $detail = $this->failingChannel->type === ChannelType::Telegram
            ? $this->failingChannel->chatName()
            : ($this->failingChannel->address ?? $this->failingChannel->user?->email);

        return $detail !== null ? $this->channelLabel().' ('.$detail.')' : $this->channelLabel();
    }

    /**
     * @param  array<string, string>  $replace
     */
    private function line(string $key, array $replace = []): string
    {
        return __('notifications.channel_failing.'.$key, $replace, $this->language()->value);
    }

    private function language(): Locale
    {
        return Locale::tryFrom((string) $this->locale) ?? Locale::current();
    }
}
