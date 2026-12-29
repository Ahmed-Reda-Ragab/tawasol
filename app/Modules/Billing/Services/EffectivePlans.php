<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Subscription;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;

/**
 * Which plan a workspace is on (S16-02):
 *
 * 1. its current subscription's plan, while the subscription keeps it (trialing, active,
 *    past_due, grace, or canceled before the end of its period: Subscription::givesPlan);
 * 2. else, for a workspace created through the private beta (WorkspaceContext::$beta), config
 *    beta.plan until the end of the day config beta.pro_until names, in the app timezone
 *    (without a date, for as long as the beta plan exists; a value that is not a date ends it);
 * 3. else the default plan (config plans.default).
 */
final class EffectivePlans
{
    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
    ) {}

    public function keyFor(WorkspaceContext $workspace): string
    {
        $subscription = $this->currentSubscription($workspace);

        if ($subscription !== null && $subscription->givesPlan()) {
            $key = $this->catalog()->findById($subscription->plan_id)?->key ?? $subscription->plan->key;

            if ($this->catalog()->exists($key)) {
                return $key;
            }
        }

        return $this->fallbackFor($workspace);
    }

    /**
     * The workspace's current subscription (whatever its status), if any.
     */
    public function currentSubscription(WorkspaceContext $workspace): ?Subscription
    {
        return $this->container->make(CurrentWorkspace::class)->runAs(
            $workspace,
            static fn (): ?Subscription => Subscription::query()->current()->first(),
        );
    }

    /**
     * The plan the workspace is on without a subscription: the beta plan while it lasts, else the default.
     */
    public function fallbackFor(WorkspaceContext $workspace): string
    {
        return $this->onBetaPlan($workspace) ? (string) $this->config->get('beta.plan') : $this->catalog()->defaultKey();
    }

    /**
     * Whether the beta plan applies to the workspace when it has no subscription.
     */
    public function onBetaPlan(WorkspaceContext $workspace): bool
    {
        $betaPlan = $this->config->get('beta.plan');

        if (! $workspace->beta || ! is_string($betaPlan) || ! $this->catalog()->exists($betaPlan)) {
            return false;
        }

        $until = $this->config->get('beta.pro_until');

        if (! is_string($until) || trim($until) === '') {
            return true;
        }

        try {
            $lastDay = CarbonImmutable::parse($until)->endOfDay();
        } catch (InvalidFormatException) {
            return false;
        }

        return ! CarbonImmutable::now()->greaterThan($lastDay);
    }

    private function catalog(): PlanCatalog
    {
        return $this->container->make(PlanCatalog::class);
    }
}
