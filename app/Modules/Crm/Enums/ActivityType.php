<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What happened on a lead's timeline (plan §6.4). Notes and follow-ups arrive in Phase 3;
 * ContactErased marks that the contact's details were erased at their request (P3-13).
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case ContactErased = 'contact_erased';
}
