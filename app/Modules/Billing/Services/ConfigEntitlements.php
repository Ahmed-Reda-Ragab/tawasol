<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;

/**
 * Phase 0 entitlements: plans from config/plans.php, every workspace on the
 * default plan. Subscriptions (P4) will decide the plan per workspace.
 *
 * A workspace created through the private beta (WorkspaceContext::$beta, P2-16) is on
 * config beta.plan (Pro) until the end of the day config beta.pro_until names, in the
 * app timezone; without a date, until subscriptions replace this class in Phase 4.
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
        $plan = $this->planOf($workspace);

        /** @var array{features: array<string, bool>, limits: array<string, int|null>} $definition */
        $definition = $this->config->get("plans.plans.{$plan}");

        return new WorkspacePlan($plan, $workspace, $definition['features'], $definition['limits'], array_map($this->insideWorkspace(...), $this->meters));
    }

    public function meterUsing(string $limit, Closure $meter): void
    {
        $this->meters[$limit] = $meter;
    }

    /**
     * The beta plan for a beta workspace while it lasts, else the default plan. A beta.pro_until
     * that is not a date ends the beta plan rather than extending it.
     */
    private function planOf(WorkspaceContext $workspace): string
    {
        $default = (string) $this->config->get('plans.default');
        $betaPlan = $this->config->get('beta.plan');

        if (! $workspace->beta || ! is_string($betaPlan) || ! is_array($this->config->get("plans.plans.{$betaPlan}"))) {
            return $default;
        }

        $until = $this->config->get('beta.pro_until');

        if (! is_string($until) || trim($until) === '') {
            return $betaPlan;
        }

        try {
            $lastDay = CarbonImmutable::parse($until)->endOfDay();
        } catch (InvalidFormatException) {
            return $default;
        }

        return CarbonImmutable::now()->greaterThan($lastDay) ? $default : $betaPlan;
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
