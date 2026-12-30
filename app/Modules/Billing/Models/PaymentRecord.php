<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What stays of a paid payment once its workspace is purged (Q13): the receipt number, plan,
 * amount and date, for the accounts. It names no workspace, person or bank reference.
 *
 * @property int $id
 * @property string $receipt_number
 * @property string $plan
 * @property int $amount minor units, what was paid
 * @property int|null $list_amount minor units, the price before the discount
 * @property int|null $discount_percent
 * @property string $currency
 * @property int $period_months
 * @property string $gateway
 * @property Carbon $paid_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['receipt_number', 'plan', 'amount', 'list_amount', 'discount_percent', 'currency', 'period_months', 'gateway', 'paid_at'])]
class PaymentRecord extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'list_amount' => 'integer',
            'discount_percent' => 'integer',
            'period_months' => 'integer',
            'paid_at' => 'datetime',
        ];
    }
}
