<?php

declare(strict_types=1);

namespace App\Modules\Platform\Models;

use App\Models\User;
use Database\Factories\Modules\Platform\Models\AdminAuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One thing a staff member did in the admin area (P1-20), with the reason they gave, or
 * an owner action the plan audits (exports, deletion, erasure: the AuditLog contract).
 * Rows are only ever added (AuditTrail, DatabaseAuditLog).
 *
 * @property int $id
 * @property int|null $actor_id
 * @property string $action
 * @property string $subject_type
 * @property string $subject_id
 * @property string|null $reason
 * @property array<string, mixed>|null $meta
 * @property Carbon $created_at
 * @property-read User|null $actor
 */
#[Fillable(['actor_id', 'action', 'subject_type', 'subject_id', 'reason', 'meta'])]
class AdminAuditLog extends Model
{
    /** @use HasFactory<AdminAuditLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
