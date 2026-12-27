<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Support\Tenancy\WorkspaceContext;
use Closure;
use Illuminate\Contracts\Config\Repository;

/**
 * Phase 0 entitlements: plans from config/plans.php, every workspace on the
 * default plan. Subscriptions (P4) will decide the plan per workspace.
 */
final class ConfigEntitlements implements Entitlements
{
    /** @var array<string, Closure(WorkspaceContext): int> */
    private array $meters = [];

    public function __construct(private readonly Repository $config) {}

    public function for(WorkspaceContext $workspace): WorkspacePlan
    {
        $plan = (string) $this->config->get('plans.default');

        /** @var array{features: array<string, bool>, limits: array<string, int|null>} $definition */
        $definition = $this->config->get("plans.plans.{$plan}");

        return new WorkspacePlan($plan, $workspace, $definition['features'], $definition['limits'], $this->meters);
    }

    public function meterUsing(string $limit, Closure $meter): void
    {
        $this->meters[$limit] = $meter;
    }
}
