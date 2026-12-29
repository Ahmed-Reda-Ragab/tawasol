<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Closure;
use Illuminate\Contracts\Container\Container;

/**
 * Entitlements from subscriptions (S16-02): the plan EffectivePlans picks (the current
 * subscription's, else the beta plan, else the default), with the features and limits the
 * plans tables give it (PlanCatalog, read once per request). The keys stay those of
 * config/plans.php, so an unknown key still throws.
 *
 * One instance (a singleton), so the usage meters other modules register are kept; what
 * changes per request or job (the current workspace, the plans read) is resolved each time.
 */
final class SubscriptionEntitlements implements Entitlements
{
    /** @var array<string, Closure(WorkspaceContext): int> */
    private array $meters = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    public function for(WorkspaceContext $workspace): WorkspacePlan
    {
        $plan = $this->container->make(EffectivePlans::class)->keyFor($workspace);
        $definition = $this->container->make(PlanCatalog::class)->definition($plan);

        return new WorkspacePlan($plan, $workspace, $definition['features'], $definition['limits'], array_map($this->insideWorkspace(...), $this->meters));
    }

    public function meterUsing(string $limit, Closure $meter): void
    {
        $this->meters[$limit] = $meter;
    }

    /**
     * Runs a meter inside the workspace it measures, so a meter can count with
     * the workspace-scoped query (`Website::count()`) even when another
     * workspace, or none, is current (admin, jobs).
     *
     * @param  Closure(WorkspaceContext): int  $meter
     * @return Closure(WorkspaceContext): int
     */
    private function insideWorkspace(Closure $meter): Closure
    {
        return fn (WorkspaceContext $workspace): int => $this->container->make(CurrentWorkspace::class)->runAs($workspace, $meter);
    }
}
