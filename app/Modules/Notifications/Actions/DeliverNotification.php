<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Actions;

use App\Modules\Crm\Contracts\AppointmentReader;
use App\Modules\Crm\Contracts\LeadReader;
use App\Modules\Crm\DTOs\AppointmentSummary;
use App\Modules\Crm\DTOs\LeadSummary;
use App\Modules\Notifications\DTOs\WeeklySummary;
use App\Modules\Notifications\Enums\ChannelType;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Enums\DisabledReason;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Exceptions\TelegramChatUnavailable;
use App\Modules\Notifications\Exceptions\TelegramRateLimited;
use App\Modules\Notifications\Mail\AppointmentRequestedMail;
use App\Modules\Notifications\Mail\ChannelFailingMail;
use App\Modules\Notifications\Mail\FollowUpDueMail;
use App\Modules\Notifications\Mail\NewLeadMail;
use App\Modules\Notifications\Mail\WeeklySummaryMail;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Services\DeliveryError;
use App\Modules\Notifications\Services\WeeklySummaries;
use App\Modules\Notifications\Telegram\AppointmentRequestedMessage;
use App\Modules\Notifications\Telegram\FollowUpDueMessage;
use App\Modules\Notifications\Telegram\NewLeadMessage;
use App\Modules\Notifications\Telegram\TelegramAvailability;
use App\Modules\Notifications\Telegram\TelegramBot;
use App\Modules\Notifications\Telegram\WeeklySummaryMessage;
use App\Modules\Sites\Contracts\WebsiteDirectory;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Throwable;

/**
 * Sends one pending delivery through its channel's driver (email or Telegram):
 * a new lead, an appointment request (P3-16), a follow-up reminder, a weekly summary
 * or a failing channel, in the recipient's language (their own choice, else the workspace's).
 * Runs in the delivery's workspace (queued jobs restore it).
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
        private readonly WeeklySummaries $summaries,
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

        $subject = match (true) {
            ! $channel->enabled => 'The channel was turned off.',
            ! $channel->wants($delivery->event) => 'The event was turned off for the channel.',
            ! $delivery->event->allowsChannel($channel->type) => 'The event cannot be sent by the channel.',
            $channel->type === ChannelType::Telegram && ! $this->telegramAvailability->isAllowedIn($this->current->require()) => 'Telegram is not available.',
            $channel->type === ChannelType::Telegram && $channel->address === null,
            $channel->type === ChannelType::Mail && $channel->user === null && $channel->address === null => 'The channel has no recipient.',
            default => $this->subject($delivery),
        };

        if (is_string($subject)) {
            $delivery->update(['status' => DeliveryStatus::Skipped, 'last_error' => $subject]);

            return;
        }

        try {
            $providerMessageId = match ($channel->type) {
                ChannelType::Mail => $this->sendMail($channel, $delivery->event, $subject),
                ChannelType::Telegram => $this->sendTelegram($channel, $delivery->event, $subject),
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
     * What the delivery's event is about, or why there is nothing to send: the lead
     * for lead.created and followup.due, the appointment for appointment.requested
     * (P3-16), the failing channel for channel.failing, the figures of the week before the
     * delivery was made for weekly.summary. A follow-up reminder is not
     * sent once the follow-up was cleared, the lead closed, or the follow-up moved to
     * a later time (that time is reminded of when it comes); a failing-channel alert
     * not once the channel works again.
     */
    private function subject(NotificationDelivery $delivery): LeadSummary|AppointmentSummary|NotificationChannel|WeeklySummary|string
    {
        if ($delivery->event === NotificationEvent::ChannelFailing) {
            $failing = NotificationChannel::query()->find($delivery->subject_id);

            return match (true) {
                $failing === null => 'The channel no longer exists.',
                ! AlertFailingChannel::isFailing(AlertFailingChannel::latestFinished($failing->id)) => 'The channel works again.',
                default => $failing,
            };
        }

        if ($delivery->event === NotificationEvent::WeeklySummary) {
            return $this->summaries->build(($delivery->created_at ?? now())->toImmutable());
        }

        if ($delivery->event === NotificationEvent::AppointmentRequested) {
            return $this->appointments->summary($delivery->subject_id) ?? 'The appointment no longer exists.';
        }

        $lead = $this->leads->summary($delivery->subject_id);

        return match (true) {
            $lead === null => 'The lead no longer exists.',
            $delivery->event === NotificationEvent::FollowUpDue && $lead->nextFollowUpAt === null => 'The follow-up was cleared.',
            $delivery->event === NotificationEvent::FollowUpDue && $lead->nextFollowUpAt->isFuture() => 'The follow-up was moved.',
            default => $lead,
        };
    }

    private function sendMail(NotificationChannel $channel, NotificationEvent $event, LeadSummary|AppointmentSummary|NotificationChannel|WeeklySummary $subject): ?string
    {
        $workspace = $this->current->require();
        $timezone = $channel->recipientTimezone($workspace);

        if ($subject instanceof NotificationChannel) {
            $latest = AlertFailingChannel::latestFinished($subject->id);
            $mail = new ChannelFailingMail($subject, $latest->count(), $latest->first()?->last_error, $latest->last()?->updated_at, $timezone);
        } elseif ($subject instanceof WeeklySummary) {
            $mail = new WeeklySummaryMail($subject, $workspace->name);
        } elseif ($subject instanceof AppointmentSummary) {
            $mail = new AppointmentRequestedMail($subject, $this->websiteName($subject), $timezone);
        } else {
            $mail = $event === NotificationEvent::FollowUpDue
                ? new FollowUpDueMail($subject, $this->websiteName($subject), $timezone)
                : new NewLeadMail($subject, $this->websiteName($subject), $timezone);
        }

        return Mail::to($channel->address ?? $channel->user)->send($mail->locale($channel->recipientLocale($workspace)->value))?->getMessageId();
    }

    private function sendTelegram(NotificationChannel $channel, NotificationEvent $event, LeadSummary|AppointmentSummary|NotificationChannel|WeeklySummary $subject): string
    {
        if ($subject instanceof NotificationChannel) {
            throw new LogicException('channel.failing is sent by email only.');
        }

        $workspace = $this->current->require();

        $message = match (true) {
            $subject instanceof WeeklySummary => new WeeklySummaryMessage($subject, $workspace->name, $channel->recipientLocale($workspace)),
            $subject instanceof AppointmentSummary => new AppointmentRequestedMessage(
                appointment: $subject,
                websiteName: $this->websiteName($subject),
                locale: $channel->recipientLocale($workspace),
                timezone: $channel->recipientTimezone($workspace),
                hideContactDetails: $channel->hidesContactDetails(),
            ),
            $event === NotificationEvent::FollowUpDue => new FollowUpDueMessage(
                lead: $subject,
                locale: $channel->recipientLocale($workspace),
                timezone: $channel->recipientTimezone($workspace),
                hideContactDetails: $channel->hidesContactDetails(),
            ),
            default => new NewLeadMessage(
                lead: $subject,
                websiteName: $this->websiteName($subject),
                locale: $channel->recipientLocale($workspace),
                timezone: $channel->recipientTimezone($workspace),
                hideContactDetails: $channel->hidesContactDetails(),
            ),
        };

        return $this->telegram->sendMessage((string) $channel->address, $message->html());
    }

    private function websiteName(LeadSummary|AppointmentSummary $subject): ?string
    {
        return $subject->websiteId !== null ? ($this->websites->names([$subject->websiteId])[$subject->websiteId] ?? null) : null;
    }
}
