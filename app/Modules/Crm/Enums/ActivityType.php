<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What happened on a lead's or a contact's timeline (plan §6.4): a lead received or
 * added by hand, a status change, a note, a follow-up set or cleared (P3-05), and two
 * contacts merged into one (P3-03).
 * Appointment: the owner confirmed, proposed another time or changed the status of the
 * lead's appointment (P3-16); its payload says which (CrmActivity::summary).
 * ContactErased marks that the contact's details were erased at their request (P3-13).
 */
enum ActivityType: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case Appointment = 'appointment';
    case NoteAdded = 'note_added';
    case ContactErased = 'contact_erased';
    case FollowUpChanged = 'follow_up_changed';
    case ContactMerged = 'contact_merged';
}
