<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * The event catalog (plan §8.2): what an owner can be told about. Every event
 * is on for every channel until the owner turns it off. Follow-ups and billing
 * join with their phases.
 */
enum NotificationEvent: string
{
    /** A clean lead from any website form (Crm\Events\LeadCreated). */
    case LeadCreated = 'lead.created';

    /** A visitor requests an appointment (Crm\Events\AppointmentRequested, P3-16); its lead raises no lead.created. */
    case AppointmentRequested = 'appointment.requested';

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
