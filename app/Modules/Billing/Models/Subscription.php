<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Support\Tenancy\BelongsToWorkspace;
use Carbon\CarbonInterface;
use Database\Factories\Modules\Billing\Models\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A workspace's subscription to a plan (P4-03). The current one has no ended_at (and holds
 * the workspace id in current_for); older ones are kept as history. Its status only changes
 * through SubscriptionLifecycle, which checks SubscriptionStatus::next() and audits each move.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $current_for
 * @property int $plan_id
 * @property SubscriptionStatus $status
 * @property BillingMode $billing_mode
 * @property int|null $period_months
 * @property string|null $currency
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $past_due_since
 * @property Carbon|null $grace_ends_at
 * @property bool $cancel_at_period_end
 * @property Carbon|null $canceled_at
 * @property Carbon|null $ended_at
 * @property string|null $gateway
 * @property string|null $gateway_customer_ref
 * @property string|null $gateway_subscription_ref
 * @property int|null $discount_percent the founder discount (billing:migrate-beta), off every payment ordered until discount_ends_at
 * @property Carbon|null $discount_ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Plan $plan
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable([
    'plan_id', 'status', 'billing_mode', 'period_months', 'currency', 'current_period_start', 'current_period_end',
    'trial_ends_at', 'past_due_since', 'grace_ends_at', 'cancel_at_period_end', 'canceled_at', 'ended_at',
    'gateway', 'gateway_customer_ref', 'gateway_subscription_ref',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use BelongsToWorkspace, HasFactory, HasUlids;

    /**
     * Same as the column default, so a new model answers before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'cancel_at_period_end' => false,
    ];

    /**
     * Holds the workspace id while the subscription is current, so the unique index keeps
     * one current subscription per workspace.
     */
    protected static function booted(): void
    {
        static::creating(static function (Subscription $subscription): void {
            $subscription->current_for = $subscription->ended_at === null ? $subscription->workspace_id : null;
        });

        static::saving(static function (Subscription $subscription): void {
            if ($subscription->exists && $subscription->isDirty('ended_at')) {
                $subscription->current_for = $subscription->ended_at === null ? $subscription->workspace_id : null;
            }
        });
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Whether the subscription's plan applies at that moment (now by default): a status that
     * keeps the plan, and for a canceled one, a period that has not ended yet.
     */
    public function givesPlan(?CarbonInterface $at = null): bool
    {
        if ($this->ended_at !== null || ! $this->status->keepsPlan()) {
            return false;
        }

        if ($this->status === SubscriptionStatus::Canceled) {
            return $this->current_period_end !== null && $this->current_period_end->isAfter($at ?? now());
        }

        return true;
    }

    public function isPrepaid(): bool
    {
        return $this->billing_mode === BillingMode::Prepaid;
    }

    public function isRecurring(): bool
    {
        return $this->billing_mode === BillingMode::Recurring;
    }

    public function isTrial(): bool
    {
        return $this->status === SubscriptionStatus::Trialing;
    }

    /**
     * Whether the owner may cancel it: a paid subscription that is running and not canceled yet.
     */
    public function isCancelable(): bool
    {
        return $this->ended_at === null && in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true);
    }

    /**
     * The workspace's current subscription, if any.
     *
     * @param  Builder<self>  $query
     */
    protected function scopeCurrent(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_mode' => BillingMode::class,
            'period_months' => 'integer',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'trial_ends_at' => 'datetime',
            'past_due_since' => 'datetime',
            'grace_ends_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
            'canceled_at' => 'datetime',
            'ended_at' => 'datetime',
            'discount_percent' => 'integer',
            'discount_ends_at' => 'datetime',
        ];
    }
}
