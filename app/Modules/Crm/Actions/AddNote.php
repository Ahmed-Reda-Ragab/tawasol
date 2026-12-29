<?php

declare(strict_types=1);

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\CrmActivity;
use App\Modules\Crm\Models\CrmNote;
use App\Modules\Crm\Models\Lead;
use Illuminate\Support\Facades\DB;

/**
 * Writes a member's note on a contact, or on one of their leads (P3-04), with
 * its note_added entry on the timeline. A lead's note also belongs to the
 * lead's contact, so the contact's timeline shows it too.
 */
final class AddNote
{
    public function handle(Contact|Lead $subject, User $author, string $body): CrmNote
    {
        $lead = $subject instanceof Lead ? $subject : null;
        $contactId = $subject instanceof Lead ? $subject->contact_id : $subject->id;

        return DB::transaction(static function () use ($lead, $contactId, $author, $body): CrmNote {
            $note = CrmNote::query()->create([
                'contact_id' => $contactId,
                'lead_id' => $lead?->id,
                'author_id' => $author->getKey(),
                'body' => trim($body),
            ]);

            CrmActivity::query()->create([
                'lead_id' => $lead?->id,
                'contact_id' => $contactId,
                'note_id' => $note->id,
                'type' => ActivityType::NoteAdded,
                'actor_id' => $author->getKey(),
                'occurred_at' => $note->created_at ?? now(),
            ]);

            return $note;
        });
    }
}
