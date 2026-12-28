<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * The event catalog (plan §8.2): what an owner can be told about. Every event
 * is on for every channel until the owner turns it off. Follow-ups, appointments
 * and billing join with their phases.
 */
enum NotificationEvent: string
{
    /** A clean lead from any website form (Crm\Events\LeadCreated). */
    case LeadCreated = 'lead.created';
}
