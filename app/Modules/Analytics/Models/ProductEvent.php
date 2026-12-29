<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Models;

use Database\Factories\Modules\Analytics\Models\ProductEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One product analytics event (P1-19). Platform-wide data for staff metrics, written by
 * system code for any workspace, so it is not scoped to the current workspace.
 *
 * @property int $id
 * @property string|null $workspace_id
 * @property int|null $user_id
 * @property string $name
 * @property array<string, mixed>|null $properties
 * @property Carbon $occurred_at
 */
#[Fillable(['workspace_id', 'user_id', 'name', 'properties', 'occurred_at'])]
class ProductEvent extends Model
{
    /** @use HasFactory<ProductEventFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
