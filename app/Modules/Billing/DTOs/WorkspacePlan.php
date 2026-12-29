<?php

declare(strict_types=1);

namespace App\Modules\Billing\DTOs;

use App\Support\Tenancy\WorkspaceContext;
use Closure;
use InvalidArgumentException;
use LogicException;

/**
 * One workspace's plan, answered from its features and limits.
 * An unknown key throws, so a typo can never silently deny or allow.
 */
final readonly class WorkspacePlan
{
    /**
     * @param  array<string, bool>  $features
     * @param  array<string, int|null>  $limits
     * @param  array<string, Closure(WorkspaceContext): int>  $meters
     */
    public function __construct(
        public string $plan,
        public WorkspaceContext $workspace,
        private array $features,
        private array $limits,
        private array $meters,
    ) {}

    public function allows(string $feature): bool
    {
        if (! array_key_exists($feature, $this->features)) {
            throw new InvalidArgumentException("Unknown plan feature [{$feature}]. Features are defined in config/plans.php.");
        }

        return $this->features[$feature];
    }

    /**
     * The plan's limit; null means unlimited.
     */
    public function limit(string $limit): ?int
    {
        if (! array_key_exists($limit, $this->limits)) {
            throw new InvalidArgumentException("Unknown plan limit [{$limit}]. Limits are defined in config/plans.php.");
        }

        return $this->limits[$limit];
    }

    /**
     * How many are left before the limit (never below 0); null means unlimited.
     */
    public function remaining(string $limit): ?int
    {
        $max = $this->limit($limit);

        if ($max === null) {
            return null;
        }

        return max(0, $max - $this->used($limit));
    }

    /**
     * How much of the limit the workspace uses now, from the owning module's meter. It can be
     * more than the limit after the plan dropped (P4-05).
     */
    public function used(string $limit): int
    {
        $this->limit($limit);

        if (! array_key_exists($limit, $this->meters)) {
            throw new LogicException("No usage meter for plan limit [{$limit}]. The owning module registers one with Entitlements::meterUsing().");
        }

        return ($this->meters[$limit])($this->workspace);
    }

    /**
     * Whether the workspace uses more than the limit allows (after its plan dropped); never for an unlimited one.
     */
    public function isOver(string $limit): bool
    {
        $max = $this->limit($limit);

        return $max !== null && $this->used($limit) > $max;
    }
}
