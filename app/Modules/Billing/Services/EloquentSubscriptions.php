<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Subscriptions;
use App\Modules\Billing\DTOs\SubscriptionSummary;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Subscription;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;

/**
 * Reads the subscription inside the workspace asked about.
 */
final class EloquentSubscriptions implements Subscriptions
{
    public function __construct(
        private readonly EffectivePlans $plans,
        private readonly PlanCatalog $catalog,
    ) {}

    public function summaryFor(WorkspaceContext $workspace): SubscriptionSummary
    {
        $plan = $this->plans->keyFor($workspace);
        $subscription = $this->plans->currentSubscription($workspace);
        $givesPlan = $subscription?->givesPlan() === true;

        return new SubscriptionSummary(
            plan: $plan,
            planName: $this->catalog->name($plan),
            status: $subscription?->status->value,
            statusLabel: $subscription?->status->label(),
            statusColor: $subscription?->status->color(),
            endsAt: $subscription !== null ? self::endOf($subscription) : null,
            cancelAtPeriodEnd: $subscription->cancel_at_period_end ?? false,
            beta: ! $givesPlan && $this->plans->onBetaPlan($workspace),
        );
    }

    /**
     * When the plan stops unless the owner pays: the trial's end, the grace period's end, or the period's end.
     */
    public static function endOf(Subscription $subscription): ?CarbonImmutable
    {
        $end = match ($subscription->status) {
            SubscriptionStatus::Trialing => $subscription->trial_ends_at,
            SubscriptionStatus::Grace => $subscription->grace_ends_at,
            default => $subscription->current_period_end,
        };

        return $end?->toImmutable();
    }
}
