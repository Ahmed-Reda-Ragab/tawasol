<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Catalog\Models\ServiceAddonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Something a client may add to a service for a price (S25), in the service's currency.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $service_id
 * @property string $name
 * @property int $price_amount minor units (piasters, cents)
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'price_amount', 'sort_order'])]
class ServiceAddon extends Model
{
    /** @use HasFactory<ServiceAddonFactory> */
    use BelongsToWorkspace, HasFactory, HasTranslations, HasUlids;

    /** @var list<string> */
    public array $translatable = ['name'];

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_amount' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
