<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What happened on a lead's or a contact's timeline (plan §6.4): a lead received or
 * added by hand, a status change, a note, a follow-up set or cleared (P3-05), and two
 * contacts merged into one (P3-03).
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case NoteAdded = 'note_added';
    case FollowUpChanged = 'follow_up_changed';
    case ContactMerged = 'contact_merged';
}
