<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;

/**
 * Phase 0 entitlements: plans from config/plans.php, every workspace on the
 * default plan. Subscriptions (P4) will decide the plan per workspace.
 */
final class ConfigEntitlements implements Entitlements
{
    /** @var array<string, Closure(WorkspaceContext): int> */
    private array $meters = [];

    public function __construct(
        private readonly Repository $config,
        private readonly Container $container,
    ) {}

    public function for(WorkspaceContext $workspace): WorkspacePlan
    {
        $plan = (string) $this->config->get('plans.default');

        /** @var array{features: array<string, bool>, limits: array<string, int|null>} $definition */
        $definition = $this->config->get("plans.plans.{$plan}");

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
