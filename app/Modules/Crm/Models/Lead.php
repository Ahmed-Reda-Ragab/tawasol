<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadPriority;
use App\Modules\Crm\Enums\LeadSource;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\LostReason;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\LeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * An inquiry from a contact, moving through the pipeline (plan §6.1, §6.4).
 * Every clean form submission makes a new one; a contact can have many.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $contact_id
 * @property string|null $website_id
 * @property LeadOrigin $origin
 * @property LeadSource $source where the person came from (S24)
 * @property FormType|null $form_type
 * @property LeadStatus $status
 * @property LeadPriority $priority
 * @property string|null $service_id
 * @property array<string, mixed>|null $package the service as it was when it was asked for (RequestedPackage)
 * @property string|null $submission_id
 * @property string|null $message the visitor's message
 * @property int|null $value_amount a won lead's value in minor units (piasters, cents)
 * @property string|null $currency ISO 4217, set with value_amount: the workspace currency at the time
 * @property LostReason|null $lost_reason_code why a lost lead was lost, picked from the ready reasons
 * @property string|null $lost_reason why a lost lead was lost, as the owner wrote it
 * @property Carbon|null $status_changed_at
 * @property Carbon|null $closed_at when the lead was won or lost; null while it is open
 * @property Carbon|null $next_follow_up_at when to get back to the lead (UTC); cleared when it closes (P3-05)
 * @property Carbon|null $follow_up_reminded_at when the follow-up.due reminder went out for next_follow_up_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Contact $contact
 * @property-read FormSubmission|null $submission
 * @property-read Collection<int, CrmActivity> $activities
 * @property-read Appointment|null $appointment
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, CrmNote> $notes
 */
#[Fillable([
    'contact_id', 'website_id', 'origin', 'source', 'form_type', 'status', 'priority', 'service_id', 'package', 'submission_id', 'message',
    'value_amount', 'currency', 'lost_reason_code', 'lost_reason', 'status_changed_at', 'closed_at',
    'next_follow_up_at', 'follow_up_reminded_at',
])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, SoftDeletes;

    /** @var array<string, string> */
    protected $attributes = [
        'status' => 'new',
        'source' => 'website',
        'priority' => 'normal',
    ];

    /**
     * The first line of the visitor's message, shortened for the inbox list.
     */
    public function messagePreview(int $length = 140): ?string
    {
        foreach (preg_split('/\R/u', (string) $this->message) ?: [] as $line) {
            if (trim($line) !== '') {
                return Str::limit(trim($line), $length);
            }
        }

        return null;
    }

    /**
     * A won lead's value in the formatter's language ("EGP 1,500.00"), or null without one.
     */
    public function formattedValue(?LocalizedFormatter $format = null): ?string
    {
        if ($this->value_amount === null || $this->currency === null) {
            return null;
        }

        return ($format ?? LocalizedFormatter::current())->money($this->value_amount, $this->currency);
    }

    /**
     * Why the lead was lost, on one line, or null when no reason was given.
     */
    public function lostReasonText(): ?string
    {
        return LostReason::describe($this->lost_reason_code, $this->lost_reason);
    }

    /**
     * True when the lead's follow-up time has passed (P3-05).
     */
    public function followUpIsOverdue(): bool
    {
        return $this->next_follow_up_at !== null && $this->next_follow_up_at->isPast();
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<FormSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    /**
     * The lead's timeline, newest first. Events in the same second keep the order they were written in.
     *
     * @return HasMany<CrmActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class)->latest('occurred_at')->latest('id');
    }

    /**
     * The appointment of a lead from an appointment request (P3-16).
     *
     * @return HasOne<Appointment, $this>
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }

    /**
     * @return MorphToMany<Tag, $this, Taggable>
     */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->using(Taggable::class)->orderBy('name');
    }

    /**
     * The lead's own tags and its contact's, once each, by name: what the leads
     * list shows and filters by. Load tags and contact.tags first.
     *
     * @return Collection<int, Tag>
     */
    public function tagsWithContact(): Collection
    {
        return $this->tags->merge($this->contact->tags)->unique('id')->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * @return HasMany<CrmNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CrmNote::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => LeadOrigin::class,
            'source' => LeadSource::class,
            'form_type' => FormType::class,
            'status' => LeadStatus::class,
            'priority' => LeadPriority::class,
            'package' => 'array',
            'lost_reason_code' => LostReason::class,
            'value_amount' => 'integer',
            'status_changed_at' => 'datetime',
            'closed_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'follow_up_reminded_at' => 'datetime',
        ];
    }
}
