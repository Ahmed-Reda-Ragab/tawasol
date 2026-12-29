<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\CrmNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's note on a contact, or on one of the contact's leads (P3-04). The
 * body is encrypted at rest, like the form answers. Only its author may
 * change or delete it; the timeline shows it through a note_added activity.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $contact_id always set: a lead's note belongs to its contact too
 * @property string|null $lead_id null for a note on the contact alone
 * @property int|null $author_id null once the author's account is deleted
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Contact $contact
 * @property-read Lead|null $lead
 * @property-read User|null $author
 */
#[Fillable(['contact_id', 'lead_id', 'author_id', 'body'])]
class CrmNote extends Model
{
    /** @use HasFactory<CrmNoteFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const int BODY_MAX_LENGTH = 5000;

    /**
     * True once the body was changed after the note was written.
     */
    public function wasEdited(): bool
    {
        return $this->created_at !== null
            && $this->updated_at !== null
            && $this->updated_at->greaterThan($this->created_at);
    }

    public function isWrittenBy(User $user): bool
    {
        return $this->author_id !== null && $this->author_id === $user->getKey();
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
        ];
    }
}
