<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Modules\Crm\Enums\AppointmentStatus;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Crm\Models\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An appointment request and what the owner decided (plan §7.3, P3-16). One per lead, made
 * by the intake with the lead (origin appointment).
 *
 * What the visitor asked: preferred_date, time_preference (morning, afternoon, evening or
 * specific) and preferred_time (H:i), and notes, always encrypted at rest. sensitive copies
 * the website's health-information setting, so alerts and messages leave the details out.
 *
 * What the owner decided: starts_at (UTC) with duration_minutes and the timezone it was set
 * in, or proposed_at for another time offered while it stays requested.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $lead_id
 * @property string $contact_id
 * @property string|null $website_id
 * @property string|null $service_id
 * @property AppointmentStatus $status
 * @property Carbon $preferred_date
 * @property string|null $time_preference
 * @property string|null $preferred_time
 * @property string|null $notes
 * @property bool $sensitive
 * @property string|null $locale the visitor's language
 * @property Carbon|null $starts_at
 * @property int|null $duration_minutes
 * @property Carbon|null $proposed_at
 * @property string|null $timezone
 * @property Carbon|null $status_changed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Lead $lead
 * @property-read Contact $contact
 */
#[Fillable(['lead_id', 'contact_id', 'website_id', 'service_id', 'status', 'preferred_date', 'time_preference', 'preferred_time', 'notes', 'sensitive', 'locale', 'starts_at', 'duration_minutes', 'proposed_at', 'timezone', 'status_changed_at'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const int DEFAULT_DURATION = 30;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 'requested',
        'sensitive' => false,
    ];

    /**
     * What the visitor asked for, in the dashboard language: "Saturday, January 2, 2027 · Morning".
     */
    public function requestedText(?LocalizedFormatter $format = null): string
    {
        $format ??= LocalizedFormatter::current();
        $parts = [$format->calendarDay($this->preferred_date->toDateString())];

        if ($this->preferred_time !== null) {
            $parts[] = $format->timeOfDay($this->preferred_time);
        } elseif ($this->time_preference !== null) {
            $parts[] = (string) __('forms.options.time_preference.'.$this->time_preference);
        }

        return implode(' · ', $parts);
    }

    /**
     * The confirmed start in the time zone it was set in, or null before it is confirmed.
     */
    public function localStart(): ?CarbonImmutable
    {
        return $this->starts_at?->toImmutable()->setTimezone($this->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE);
    }

    /**
     * The other time the owner proposed, in the time zone it was set in.
     */
    public function localProposal(): ?CarbonImmutable
    {
        return $this->proposed_at?->toImmutable()->setTimezone($this->timezone ?? LocalizedFormatter::DEFAULT_TIMEZONE);
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'preferred_date' => 'date',
            'notes' => 'encrypted',
            'sensitive' => 'boolean',
            'starts_at' => 'datetime',
            'duration_minutes' => 'integer',
            'proposed_at' => 'datetime',
            'status_changed_at' => 'datetime',
        ];
    }
}
