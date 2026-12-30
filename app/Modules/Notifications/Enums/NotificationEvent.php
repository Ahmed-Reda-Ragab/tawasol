<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * The event catalog (plan §8.2): what an owner can be told about. Every event
 * is on for every channel until the owner turns it off. Billing joins with its
 * phase: a new case shows on the settings page by itself.
 */
enum NotificationEvent: string
{
    /** A clean lead from any website form (Crm\Events\LeadCreated). */
    case LeadCreated = 'lead.created';

    /** A visitor requests an appointment (Crm\Events\AppointmentRequested, P3-16); its lead raises no lead.created. */
    case AppointmentRequested = 'appointment.requested';

    /** A lead's follow-up time has come (Crm\Events\LeadFollowUpDue, P3-05). */
    case FollowUpDue = 'followup.due';

    /** The workspace's week in figures, on Sunday morning (SendWeeklySummariesCommand). */
    case WeeklySummary = 'weekly.summary';

    /** A channel failed several alerts in a row (AlertFailingChannel, P3-10); by email only. */
    case ChannelFailing = 'channel.failing';

    /**
     * Whether the event can be sent through this kind of channel.
     */
    public function allowsChannel(ChannelType $type): bool
    {
        return $this !== self::ChannelFailing || $type === ChannelType::Mail;
    }

    /**
     * Its name on the notification settings page.
     */
    public function label(): string
    {
        return __('notifications.events.'.$this->value);
    }

    /**
     * When it happens, in one line.
     */
    public function hint(): string
    {
        return __('notifications.event_hints.'.$this->value);
    }
}
