<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\FeatureKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One feature or limit of a plan: a flag stores 1 or 0, a limit its count (null = unlimited).
 *
 * @property int $id
 * @property int $plan_id
 * @property string $key
 * @property FeatureKind $kind
 * @property int|null $value
 * @property-read Plan $plan
 */
#[Fillable(['plan_id', 'key', 'kind', 'value'])]
class PlanFeature extends Model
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
            'kind' => FeatureKind::class,
            'value' => 'integer',
        ];
    }
}
