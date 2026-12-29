<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Crm\Contracts\AppointmentReader;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Exceptions\TelegramChatUnavailable;
use App\Modules\Notifications\Exceptions\TelegramRateLimited;
use App\Modules\Notifications\Mail\AppointmentRequestedMail;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Services\DeliveryError;
use App\Modules\Notifications\Telegram\AppointmentRequestedMessage;
use App\Modules\Notifications\Telegram\NewLeadMessage;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Modules\Notifications\Telegram\TelegramBot;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one pending delivery through its channel's driver (email or Telegram):
 * a new lead, or an appointment request (P3-16), in the recipient's language (their own choice, else the workspace's). Runs in
 * the delivery's workspace (queued jobs restore it).
 *
 * A delivery that was sent, failed or skipped is left alone, so a retry never
 * sends twice. A send that throws records the error and rethrows, so the queue
 * tries again (a 429 is released by SendDelivery after Telegram's retry_after).
 * A chat that refuses the bot (403) cannot be retried: its channels are stopped
 * and the delivery fails at once. The lead itself is never touched.
 */
final class DeliverNotification
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly LeadReader $leads,
        private readonly AppointmentReader $appointments,
        private readonly WebsiteDirectory $websites,
        private readonly TelegramBot $telegram,
        private readonly TelegramAvailability $telegramAvailability,
        private readonly DisableTelegramChannels $disableTelegram,
        private readonly RecordFailedDelivery $recordFailure,
    ) {}

    /**
     * @throws TelegramRateLimited when Telegram asks to wait; SendDelivery releases the job
     */
    public function handle(string $deliveryId, int $attempt): void
    {
        $delivery = NotificationDelivery::query()->with(['channel.user', 'channel.preferences'])->find($deliveryId);

        if ($delivery === null || $delivery->status !== DeliveryStatus::Pending) {
            return;
        }

        $delivery->update(['attempts' => $attempt]);
        $channel = $delivery->channel;

        $lead = match (true) {
            ! $channel->enabled => 'The channel was turned off.',
            ! $channel->wants($delivery->event) => 'The event was turned off for the channel.',
            $channel->type === ChannelType::Telegram && ! $this->telegramAvailability->isAllowedIn($this->current->require()) => 'Telegram is not available.',
            $channel->type === ChannelType::Telegram && $channel->address === null,
            $channel->type === ChannelType::Mail && $channel->user === null && $channel->address === null => 'The channel has no recipient.',
            default => $this->subject($delivery),
        };

        if (is_string($lead)) {
            $delivery->update(['status' => DeliveryStatus::Skipped, 'last_error' => $lead]);

            return;
        }

        try {
            $providerMessageId = match ($channel->type) {
                ChannelType::Mail => $this->sendMail($channel, $lead),
                ChannelType::Telegram => $this->sendTelegram($channel, $lead),
            };
        } catch (TelegramChatUnavailable $exception) {
            $this->disableTelegram->handle((string) $channel->address, DisabledReason::Blocked);
            $this->recordFailure->handle($delivery->id, $exception);

            return;
        } catch (Throwable $exception) {
            $delivery->update(['last_error' => DeliveryError::describe($exception)]);

            throw $exception;
        }

        $delivery->update([
            'status' => DeliveryStatus::Sent,
            'sent_at' => now(),
            'provider_message_id' => $providerMessageId,
            'last_error' => null,
        ]);
    }

    /**
     * What the delivery's event is about, or why there is nothing to send.
     */
    private function subject(NotificationDelivery $delivery): LeadSummary|AppointmentSummary|string
    {
        return match ($delivery->event) {
            NotificationEvent::LeadCreated => $this->leads->summary($delivery->subject_id) ?? 'The lead no longer exists.',
            NotificationEvent::AppointmentRequested => $this->appointments->summary($delivery->subject_id) ?? 'The appointment no longer exists.',
        };
    }

    private function sendMail(NotificationChannel $channel, LeadSummary|AppointmentSummary $lead): ?string
    {
        $workspace = $this->current->require();
        $mail = $lead instanceof AppointmentSummary
            ? new AppointmentRequestedMail($lead, $this->websiteName($lead), $channel->recipientTimezone($workspace))
            : new NewLeadMail($lead, $this->websiteName($lead), $channel->recipientTimezone($workspace));
        $mail->locale($channel->recipientLocale($workspace)->value);

        return Mail::to($channel->address ?? $channel->user)->send($mail)?->getMessageId();
    }

    private function sendTelegram(NotificationChannel $channel, LeadSummary|AppointmentSummary $lead): string
    {
        $workspace = $this->current->require();

        if ($lead instanceof AppointmentSummary) {
            $message = new AppointmentRequestedMessage(
                appointment: $lead,
                websiteName: $this->websiteName($lead),
                locale: $channel->recipientLocale($workspace),
                timezone: $channel->recipientTimezone($workspace),
                hideContactDetails: $channel->hidesContactDetails(),
            );

            return $this->telegram->sendMessage((string) $channel->address, $message->html());
        }

        $message = new NewLeadMessage(
            lead: $lead,
            websiteName: $this->websiteName($lead),
            locale: $channel->recipientLocale($workspace),
            timezone: $channel->recipientTimezone($workspace),
            hideContactDetails: $channel->hidesContactDetails(),
        );

        return $this->telegram->sendMessage((string) $channel->address, $message->html());
    }

    private function websiteName(LeadSummary|AppointmentSummary $lead): ?string
    {
        return $lead->websiteId !== null ? ($this->websites->names([$lead->websiteId])[$lead->websiteId] ?? null) : null;
    }
}
