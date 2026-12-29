<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A drop in plan (P4-05): which websites the owner keeps published, and when the ones over
 * the new limit are unpublished. Pending until it is enforced or canceled.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $subscription_id
 * @property string $from_plan
 * @property string $to_plan
 * @property Carbon $takes_effect_at
 * @property Carbon $enforce_at
 * @property list<string>|null $keep_website_ids
 * @property Carbon|null $chosen_at
 * @property Carbon|null $enforced_at
 * @property int|null $unpublished_count
 * @property Carbon|null $canceled_at
 * @property Carbon|null $created_at
 */
#[Fillable(['subscription_id', 'from_plan', 'to_plan', 'takes_effect_at', 'enforce_at'])]
class PlanDowngrade extends Model
{
    use BelongsToWorkspace, HasUlids;

    public function isPending(): bool
    {
        return $this->enforced_at === null && $this->canceled_at === null;
    }

    /**
     * Neither enforced nor canceled yet.
     *
     * @param  Builder<self>  $query
     */
    protected function scopePending(Builder $query): void
    {
        $query->whereNull('enforced_at')->whereNull('canceled_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'takes_effect_at' => 'datetime',
            'enforce_at' => 'datetime',
            'keep_website_ids' => 'array',
            'chosen_at' => 'datetime',
            'enforced_at' => 'datetime',
            'unpublished_count' => 'integer',
            'canceled_at' => 'datetime',
        ];
    }
}
