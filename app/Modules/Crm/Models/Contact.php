<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\ContactLifecycleStage;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A person who contacted the workspace (plan §6.1). One per person: the intake
 * matches a new submission by normalized email or E.164 phone. A contact belongs
 * to the workspace, never to one website (§6.6).
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $name
 * @property string|null $email as typed
 * @property string|null $email_normalized trimmed and lowercased; dots are kept
 * @property string|null $phone as typed
 * @property string|null $phone_e164
 * @property string|null $company set by the owner (P3-03)
 * @property string|null $locale
 * @property ContactLifecycleStage $lifecycle_stage
 * @property LeadOrigin $source_origin how the contact first arrived
 * @property string|null $source_website_id the website they first wrote through
 * @property Carbon $first_seen_at
 * @property Carbon|null $last_activity_at
 * @property Carbon|null $erased_at when their details were erased at their request (P3-13)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Lead> $leads
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, CrmNote> $notes
 * @property-read Collection<int, CrmActivity> $activities
 */
#[Fillable([
    'name', 'email', 'email_normalized', 'phone', 'phone_e164', 'company', 'locale', 'lifecycle_stage',
    'source_origin', 'source_website_id', 'first_seen_at', 'last_activity_at',
])]
class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, SoftDeletes;

    /** @var array<string, string> */
    protected $attributes = [
        'lifecycle_stage' => 'lead',
    ];

    /**
     * How the inbox names the contact: their name, else how to reach them; an
     * erased contact is named as such.
     */
    public function displayName(): string
    {
        if ($this->isErased()) {
            return __('crm.erased_contact');
        }

        foreach ([$this->name, $this->email, $this->phone] as $candidate) {
            if ($candidate !== null && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return __('crm.unnamed');
    }

    /**
     * Whether their name, email, phone and answers were erased (EraseContact).
     */
    public function isErased(): bool
    {
        return $this->erased_at !== null;
    }

    /**
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * @return MorphToMany<Tag, $this, Taggable>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->using(Taggable::class)->orderBy('name');
    }

    /**
     * @return HasMany<CrmNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CrmNote::class);
    }

    /**
     * Everything that happened with this person and their leads, newest first:
     * the contact's timeline (plan §6.4).
     *
     * @return HasMany<CrmActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class)->latest('occurred_at')->latest('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lifecycle_stage' => ContactLifecycleStage::class,
            'source_origin' => LeadOrigin::class,
            'first_seen_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'erased_at' => 'datetime',
        ];
    }
}
