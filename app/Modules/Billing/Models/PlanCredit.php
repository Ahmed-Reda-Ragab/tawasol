<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Billing\Models\PlanCreditFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Free plan days owed to a workspace (Contracts\PlanCredits), used once applied_at is set.
 *
 * @property string $id
 * @property string $workspace_id
 * @property int $days
 * @property string $source what they were given for, e.g. "invite"
 * @property string $source_key what makes this gift unique within its source
 * @property Carbon|null $applied_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['days', 'source', 'source_key', 'applied_at'])]
class PlanCredit extends Model
{
    /** @use HasFactory<PlanCreditFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'days' => 'integer',
            'applied_at' => 'datetime',
        ];
    }
}
