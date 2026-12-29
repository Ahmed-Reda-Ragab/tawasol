<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What happened on a lead's or a contact's timeline (plan §6.4). Follow-ups arrive later in Phase 3.
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case NoteAdded = 'note_added';
}
