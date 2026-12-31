<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Enums\Locale;
use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\AppointmentStatus;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadOrigin;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Enums\LostReason;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\BelongsToWorkspace;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\Crm\Models\CrmActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry on a lead's or a contact's timeline (plan §6.4). Written once, never
 * changed. A note_added entry points at its note and goes away with it.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $lead_id
 * @property string|null $contact_id
 * @property string|null $note_id the note of a note_added entry
 * @property ActivityType $type
 * @property array<string, mixed>|null $payload what changed, e.g. ['from' => 'new', 'to' => 'won', 'value' => 150000, 'currency' => 'EGP'] or ['from' => 'new', 'to' => 'lost', 'reason' => '…']
 * @property int|null $actor_id the member who acted; null for the system
 * @property Carbon $occurred_at
 * @property Carbon|null $created_at
 * @property-read Lead|null $lead
 * @property-read Contact|null $contact
 * @property-read CrmNote|null $note
 * @property-read User|null $actor
 */
#[Fillable(['lead_id', 'contact_id', 'note_id', 'type', 'payload', 'actor_id', 'occurred_at'])]
class CrmActivity extends Model
{
    /** @use HasFactory<CrmActivityFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const null UPDATED_AT = null;

    /**
     * The timeline line, in the dashboard language: "Received: Service request",
     * "Sara changed the status from "New" to "Contacted"", "Sara added a note".
     */
    public function summary(?FormType $formType = null): string
    {
        $payload = $this->payload ?? [];

        if ($this->type === ActivityType::Appointment) {
            return $this->appointmentSummary($payload);
        }

        if ($this->type === ActivityType::NoteAdded) {
            return $this->actor !== null
                ? __('crm.activity.note_added', ['actor' => $this->actor->name])
                : __('crm.activity.note_added_by_former_member');
        }

        if ($this->type === ActivityType::FollowUpChanged) {
            $key = ($payload['at'] ?? null) !== null ? 'follow_up_set' : 'follow_up_cleared';

            return $this->actor !== null
                ? __('crm.activity.'.$key, ['actor' => $this->actor->name])
                : __('crm.activity.'.$key.'_by_former_member');
        }

        if ($this->type === ActivityType::ContactMerged) {
            $replace = ['name' => match (true) {
                (bool) ($payload['erased'] ?? false) => __('crm.erased_contact'),
                is_string($payload['name'] ?? null) && $payload['name'] !== '' => $payload['name'],
                default => __('crm.unnamed'),
            }];

            return $this->actor !== null
                ? __('crm.activity.contact_merged', [...$replace, 'actor' => $this->actor->name])
                : __('crm.activity.contact_merged_by_former_member', $replace);
        }

        if ($this->type === ActivityType::StatusChanged) {
            $replace = [
                'from' => $this->statusLabel($payload['from'] ?? null),
                'to' => $this->statusLabel($payload['to'] ?? null),
            ];

            return $this->actor !== null
                ? __('crm.activity.status_changed', [...$replace, 'actor' => $this->actor->name])
                : __('crm.activity.status_changed_by_system', $replace);
        }

        if ($this->type === ActivityType::ContactErased) {
            return $this->actor !== null
                ? __('crm.activity.contact_erased', ['actor' => $this->actor->name])
                : __('crm.activity.contact_erased_by_system');
        }

        if (($payload['origin'] ?? null) === LeadOrigin::Manual->value) {
            return $this->actor !== null
                ? __('crm.activity.created_manually', ['actor' => $this->actor->name])
                : __('crm.activity.created_manually_by_former_member');
        }

        $formType ??= FormType::tryFrom((string) ($payload['form_type'] ?? ''));

        return $formType !== null
            ? __('crm.activity.created', ['form' => $formType->label()])
            : __('crm.activity.created_without_form');
    }

    /**
     * The second line of an entry: who moved a lead out of spam, when a follow-up
     * is due, what a merge moved, the value a lead was won for, or the reason it
     * was lost. Null for anything else.
     */
    public function detail(?LocalizedFormatter $format = null): ?string
    {
        $payload = $this->payload ?? [];

        if ($this->type === ActivityType::Created && ($payload['released'] ?? false) === true) {
            return $this->actor !== null
                ? __('crm.activity.released', ['actor' => $this->actor->name])
                : __('crm.activity.released_by_former_member');
        }

        if ($this->type === ActivityType::FollowUpChanged) {
            $at = is_string($payload['at'] ?? null) ? Carbon::parse($payload['at']) : null;

            return $at !== null ? __('crm.activity.follow_up_at', ['time' => ($format ?? LocalizedFormatter::current())->dateTime($at)]) : null;
        }

        if ($this->type === ActivityType::ContactMerged) {
            return __('crm.activity.contact_merged_detail', [
                'leads' => (int) ($payload['leads'] ?? 0),
                'notes' => (int) ($payload['notes'] ?? 0),
                'details' => implode(' · ', array_filter([$payload['email'] ?? null, $payload['phone'] ?? null], is_string(...))) ?: '—',
            ]);
        }

        if ($this->type !== ActivityType::StatusChanged) {
            return null;
        }

        if (is_int($payload['value'] ?? null) && is_string($payload['currency'] ?? null)) {
            return __('crm.activity.won_value', [
                'value' => ($format ?? LocalizedFormatter::current())->money($payload['value'], $payload['currency']),
            ]);
        }

        $reason = LostReason::describe(
            LostReason::tryFrom((string) ($payload['reason_code'] ?? '')),
            is_string($payload['reason'] ?? null) ? $payload['reason'] : null,
        );

        return $reason !== null ? __('crm.activity.lost_reason', ['reason' => $reason]) : null;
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
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<CrmNote, $this>
     */
    public function note(): BelongsTo
    {
        return $this->belongsTo(CrmNote::class, 'note_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * "Sara confirmed the appointment for Saturday, January 2, 2027, 5:30 PM (the visitor was emailed)".
     *
     * @param  array<string, mixed>  $payload  action (confirmed, proposed or status), to, starts_at (UTC), timezone, notified
     */
    private function appointmentSummary(array $payload): string
    {
        $actor = $this->actor !== null ? $this->actor->name : __('crm.activity.someone');
        $startsAt = is_string($payload['starts_at'] ?? null) ? CarbonImmutable::parse($payload['starts_at']) : null;
        $timezone = is_string($payload['timezone'] ?? null) ? $payload['timezone'] : LocalizedFormatter::DEFAULT_TIMEZONE;
        $time = $startsAt !== null ? (new LocalizedFormatter(Locale::current(), $timezone))->dayAndTime($startsAt) : '';

        $line = match ($payload['action'] ?? null) {
            'confirmed' => __('crm.activity.appointment_confirmed', ['actor' => $actor, 'time' => $time]),
            'proposed' => __('crm.activity.appointment_proposed', ['actor' => $actor, 'time' => $time]),
            default => __('crm.activity.appointment_status', [
                'actor' => $actor,
                'to' => AppointmentStatus::tryFrom((string) ($payload['to'] ?? ''))?->label() ?? (string) ($payload['to'] ?? ''),
            ]),
        };

        $notified = match ($payload['notified'] ?? null) {
            'email' => ' '.__('crm.activity.notified_email'),
            'whatsapp' => ' '.__('crm.activity.notified_whatsapp'),
            default => '',
        };

        return $line.$notified;
    }

    private function statusLabel(mixed $status): string
    {
        return LeadStatus::tryFrom((string) $status)?->label() ?? (string) $status;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
