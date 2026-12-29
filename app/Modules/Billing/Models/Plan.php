<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A plan (P4-03), as billing:sync-plans copied it from config/plans.php and config/billing.php.
 * Its name is translated; what it includes is in plan_features and what it costs in plan_prices.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property int $sort
 * @property bool $is_public
 * @property bool $is_default
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PlanFeature> $features
 * @property-read Collection<int, PlanPrice> $prices
 */
#[Fillable(['key', 'name', 'sort', 'is_public', 'is_default'])]
class Plan extends Model
{
    use HasTranslations;

    /** @var list<string> */
    public array $translatable = ['name'];

    /**
     * @return HasMany<PlanFeature, $this>
     */
    public function features(): HasMany
    {
        return $this->hasMany(PlanFeature::class);
    }

    /**
     * @return HasMany<PlanPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(PlanPrice::class);
    }

    /**
     * The active price for the currency and months, or null when the plan is not sold so.
     */
    public function priceFor(string $currency, int $months): ?PlanPrice
    {
        return $this->prices
            ->first(static fn (PlanPrice $price): bool => $price->active && $price->currency === $currency && $price->period_months === $months);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
            'is_public' => 'boolean',
            'is_default' => 'boolean',
        ];
    }
}
