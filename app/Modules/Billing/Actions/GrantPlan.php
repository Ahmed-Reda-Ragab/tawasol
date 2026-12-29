<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\SubscriptionLifecycle;

/**
 * Staff grant the current workspace a plan for N months, or extend it (S16-08): for money
 * received outside the app, or as a gift. It is prepaid: on the same prepaid plan the months
 * are added to the running period. No payment or receipt is made; the audit row keeps the
 * reason.
 */
final class GrantPlan
{
    public function __construct(
        private readonly SubscriptionLifecycle $lifecycle,
    ) {}

    public function handle(User $staff, Plan $plan, int $months, string $reason): Subscription
    {
        return $this->lifecycle->applyPeriod(
            plan: $plan,
            months: $months,
            mode: BillingMode::Prepaid,
            actorId: (int) $staff->getKey(),
            reason: $reason,
            action: 'subscription.granted',
        );
    }
}
