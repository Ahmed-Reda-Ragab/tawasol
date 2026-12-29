<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What happened on a lead's timeline (plan §6.4). Notes and follow-ups arrive in Phase 3.
 * Appointment: the owner confirmed, proposed another time or changed the status of the
 * lead's appointment (P3-16); its payload says which (CrmActivity::summary).
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case Appointment = 'appointment';
}
