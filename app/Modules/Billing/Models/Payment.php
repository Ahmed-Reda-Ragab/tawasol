<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Models\User;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Support\Tenancy\BelongsToWorkspace;
use Database\Factories\Modules\Billing\Models\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A payment for a plan (P4-06): pending from the checkout until the gateway (or staff, for a
 * manual payment) says it was paid or failed. A paid payment has a receipt number and points
 * at the subscription it started or extended.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $subscription_id
 * @property int $plan_id
 * @property int $amount minor units, what is paid
 * @property int|null $list_amount minor units, the plan's price before the founder discount
 * @property int|null $discount_percent the founder discount taken off the list price
 * @property string $currency
 * @property int $period_months
 * @property BillingMode $billing_mode
 * @property PaymentStatus $status
 * @property string $gateway
 * @property string|null $gateway_ref
 * @property string $reference
 * @property string|null $receipt_number
 * @property Carbon|null $paid_at
 * @property Carbon|null $failed_at
 * @property int|null $confirmed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Plan $plan
 * @property-read Subscription|null $subscription
 * @property-read User|null $confirmer
 */
#[Fillable(['plan_id', 'amount', 'list_amount', 'discount_percent', 'currency', 'period_months', 'billing_mode', 'status', 'gateway', 'gateway_ref', 'reference'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * The staff member who marked a manual payment paid.
     *
     * @return BelongsTo<User, $this>
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::Paid;
    }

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
            'billing_mode' => BillingMode::class,
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'failed_at' => 'datetime',
            'confirmed_by' => 'integer',
        ];
    }
}
