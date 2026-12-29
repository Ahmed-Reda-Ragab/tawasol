<?php

declare(strict_types=1);

namespace App\Modules\Crm\Models;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\FormType;
use App\Modules\Crm\Enums\LeadStatus;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Crm\Models\CrmActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One entry on a lead's timeline (plan §6.4). Written once, never changed.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $lead_id
 * @property string|null $contact_id
 * @property ActivityType $type
 * @property array<string, mixed>|null $payload what changed, e.g. ['from' => 'new', 'to' => 'contacted']
 * @property int|null $actor_id the member who acted; null for the system
 * @property Carbon $occurred_at
 * @property Carbon|null $created_at
 * @property-read Lead|null $lead
 * @property-read Contact|null $contact
 * @property-read User|null $actor
 */
#[Fillable(['lead_id', 'contact_id', 'type', 'payload', 'actor_id', 'occurred_at'])]
class CrmActivity extends Model
{
    /** @use HasFactory<CrmActivityFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    public const null UPDATED_AT = null;

    /**
     * The timeline line, in the dashboard language: "Received: Service request",
     * "Sara changed the status from "New" to "Contacted"".
     */
    public function summary(?FormType $formType = null): string
    {
        $payload = $this->payload ?? [];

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

        $formType ??= FormType::tryFrom((string) ($payload['form_type'] ?? ''));

        return $formType !== null
            ? __('crm.activity.created', ['form' => $formType->label()])
            : __('crm.activity.created_without_form');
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
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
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
