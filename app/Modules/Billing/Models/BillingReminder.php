<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\ReminderKind;
use App\Support\Tenancy\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A billing email that was sent, so it is never sent twice (S16-03).
 *
 * @property int $id
 * @property string $workspace_id
 * @property string $subscription_id
 * @property ReminderKind $kind
 * @property string $key
 * @property Carbon|null $created_at
 */
#[Fillable(['subscription_id', 'kind', 'key'])]
class BillingReminder extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ReminderKind::class,
        ];
    }
}
