<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Services\DeliveryError;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one pending delivery through its channel, in the recipient's language
 * (their own choice, else the workspace's). Runs in the delivery's workspace
 * (queued jobs restore it).
 *
 * A delivery that was sent, failed or skipped is left alone, so a retry never
 * sends twice. A send that throws records the error and rethrows, so the queue
 * tries again; the lead itself is never touched.
 */
final class DeliverNotification
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly LeadReader $leads,
        private readonly WebsiteDirectory $websites,
    ) {}

    public function handle(string $deliveryId, int $attempt): void
    {
        $delivery = NotificationDelivery::query()->with('channel.user')->find($deliveryId);

        if ($delivery === null || $delivery->status !== DeliveryStatus::Pending) {
            return;
        }

        $delivery->update(['attempts' => $attempt]);
        $channel = $delivery->channel;

        $message = match (true) {
            ! $channel->enabled => 'The channel was turned off.',
            $channel->type !== ChannelType::Mail => "No driver for {$channel->type->value} channels yet.",
            $channel->user === null && $channel->address === null => 'The channel has no recipient.',
            default => $this->message($delivery, $channel->user),
        };

        if (is_string($message)) {
            $delivery->update(['status' => DeliveryStatus::Skipped, 'last_error' => $message]);

            return;
        }

        try {
            Mail::to($channel->address ?? $channel->user)->send($message);
        } catch (Throwable $exception) {
            $delivery->update(['last_error' => DeliveryError::describe($exception)]);

            throw $exception;
        }

        $delivery->update(['status' => DeliveryStatus::Sent, 'sent_at' => now(), 'last_error' => null]);
    }

    /**
     * The email for the delivery's event, or why there is nothing to send.
     */
    private function message(NotificationDelivery $delivery, ?User $recipient): Mailable|string
    {
        $workspace = $this->current->require();
        $locale = Locale::tryFrom((string) $recipient?->preferredLocale()) ?? $workspace->defaultLocale;
        $timezone = $recipient->timezone ?? $workspace->timezone;

        return match ($delivery->event) {
            NotificationEvent::LeadCreated => $this->newLeadMail($delivery->subject_id, $locale, $timezone),
        };
    }

    private function newLeadMail(string $leadId, Locale $locale, string $timezone): Mailable|string
    {
        $lead = $this->leads->summary($leadId);

        if ($lead === null) {
            return 'The lead no longer exists.';
        }

        $websiteName = $lead->websiteId !== null ? ($this->websites->names([$lead->websiteId])[$lead->websiteId] ?? null) : null;

        return (new NewLeadMail($lead, $websiteName, $timezone))->locale($locale->value);
    }
}
