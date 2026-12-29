<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a plan costs for a number of months in one currency, in minor units.
 *
 * @property int $id
 * @property int $plan_id
 * @property string $currency
 * @property int $period_months
 * @property int $amount
 * @property bool $active
 * @property-read Plan $plan
 */
#[Fillable(['plan_id', 'currency', 'period_months', 'amount', 'active'])]
class PlanPrice extends Model
{
    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_months' => 'integer',
            'amount' => 'integer',
            'active' => 'boolean',
        ];
    }
}
