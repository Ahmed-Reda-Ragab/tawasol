<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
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
 * @property FormType|null $form_type
 * @property LeadStatus $status
 * @property string|null $service_id
 * @property string|null $submission_id
 * @property string|null $message the visitor's message
 * @property Carbon|null $status_changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Contact $contact
 * @property-read FormSubmission|null $submission
 * @property-read Collection<int, CrmActivity> $activities
 * @property-read Appointment|null $appointment
 */
#[Fillable(['contact_id', 'website_id', 'origin', 'form_type', 'status', 'service_id', 'submission_id', 'message', 'status_changed_at'])]
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids, SoftDeletes;

    /** @var array<string, string> */
    protected $attributes = [
        'status' => 'new',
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => LeadOrigin::class,
            'form_type' => FormType::class,
            'status' => LeadStatus::class,
            'status_changed_at' => 'datetime',
        ];
    }
}
