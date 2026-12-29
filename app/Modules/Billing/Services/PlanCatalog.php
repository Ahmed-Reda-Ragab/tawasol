<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\FeatureKind;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanFeature;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * The plans, read once per request or job (registered scoped) from the plans tables that
 * billing:sync-plans fills, and forgotten when it runs again (flush).
 *
 * config/plans.php stays the source of truth for the keys: a definition has exactly the
 * features and limits config/plans.php lists, so WorkspacePlan still refuses an unknown key.
 * Their values come from plan_features; a plan or a key the tables do not have yet (before
 * the first sync) takes its value from config/plans.php.
 */
final class PlanCatalog
{
    /** @var Collection<int, Plan>|null */
    private ?Collection $plans = null;

    public function __construct(
        private readonly Repository $config,
    ) {}

    /**
     * The key of the plan every workspace without a subscription is on.
     */
    public function defaultKey(): string
    {
        return (string) $this->config->get('plans.default');
    }

    /**
     * Whether config/plans.php defines the plan.
     */
    public function exists(string $key): bool
    {
        return is_array($this->config->get("plans.plans.{$key}"));
    }

    /**
     * What the plan includes.
     *
     * @return array{features: array<string, bool>, limits: array<string, int|null>}
     *
     * @throws InvalidArgumentException when config/plans.php does not define the plan
     */
    public function definition(string $key): array
    {
        if (! $this->exists($key)) {
            throw new InvalidArgumentException("Unknown plan [{$key}]. Plans are defined in config/plans.php.");
        }

        /** @var array{features: array<string, bool>, limits: array<string, int|null>} $configured */
        $configured = $this->config->get("plans.plans.{$key}");
        $stored = $this->storedFeatures($key);

        $features = [];

        foreach ($configured['features'] as $feature => $allowed) {
            $row = $stored[$feature] ?? null;
            $features[$feature] = $row !== null && $row->kind === FeatureKind::Flag ? $row->value === 1 : (bool) $allowed;
        }

        $limits = [];

        foreach ($configured['limits'] as $limit => $max) {
            $row = $stored[$limit] ?? null;
            $limits[$limit] = $row !== null && $row->kind === FeatureKind::Limit ? $row->value : ($max === null ? null : (int) $max);
        }

        return ['features' => $features, 'limits' => $limits];
    }

    /**
     * Every synced plan with its features and prices, in comparison order.
     *
     * @return Collection<int, Plan>
     */
    public function plans(): Collection
    {
        return $this->plans ??= Plan::query()->with(['features', 'prices'])->orderBy('sort')->orderBy('id')->get();
    }

    /**
     * The plans owners may compare and buy: public, synced and still in config/plans.php.
     *
     * @return Collection<int, Plan>
     */
    public function publicPlans(): Collection
    {
        return $this->plans()->filter(fn (Plan $plan): bool => $plan->is_public && $this->exists($plan->key))->values();
    }

    public function find(string $key): ?Plan
    {
        return $this->plans()->first(static fn (Plan $plan): bool => $plan->key === $key);
    }

    public function findById(int $id): ?Plan
    {
        return $this->plans()->first(static fn (Plan $plan): bool => $plan->id === $id);
    }

    /**
     * The plan's name in the language asked (the dashboard's by default); the key while
     * the plan is not synced.
     */
    public function name(string $key, ?string $locale = null): string
    {
        $plan = $this->find($key);

        if ($plan === null) {
            return __('billing.plans.'.$key.'.name', [], $locale);
        }

        return (string) $plan->getTranslation('name', $locale ?? app()->getLocale());
    }

    /**
     * Forget what was read, after billing:sync-plans changed the tables.
     */
    public function flush(): void
    {
        $this->plans = null;
    }

    /**
     * @return array<string, PlanFeature>
     */
    private function storedFeatures(string $key): array
    {
        $plan = $this->find($key);

        if ($plan === null) {
            return [];
        }

        return $plan->features->keyBy('key')->all();
    }
}
