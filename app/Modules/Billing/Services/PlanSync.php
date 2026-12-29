<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Enums\Locale;
use App\Modules\Billing\Enums\FeatureKind;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\PlanPrice;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use InvalidArgumentException;

/**
 * Copies the plans into the database (S16-01): every plan of config/plans.php with its
 * features and limits, its order and visibility from config/billing.php, its name in every
 * language from lang/{locale}/billing.php, and its prices from config/billing.php.
 *
 * Safe to run again: rows are updated in place. A feature no longer in config/plans.php is
 * deleted; a price no longer in config/billing.php is kept but made inactive, so payments
 * still name what they bought; a plan no longer in config/plans.php is hidden. Used by
 * billing:sync-plans and BillingPlansSeeder.
 */
final class PlanSync
{
    public function __construct(
        private readonly Repository $config,
        private readonly PlanCatalog $catalog,
    ) {}

    /**
     * @return array{plans: int, features: int, prices: int}
     */
    public function sync(): array
    {
        /** @var array<string, array{features: array<string, bool>, limits: array<string, int|null>}> $plans */
        $plans = $this->config->get('plans.plans', []);

        $counts = DB::transaction(function () use ($plans): array {
            $counts = ['plans' => 0, 'features' => 0, 'prices' => 0];

            foreach (array_keys($plans) as $position => $key) {
                $plan = $this->syncPlan((string) $key, $position);
                $counts['plans']++;
                $counts['features'] += $this->syncFeatures($plan, $plans[$key]);
                $counts['prices'] += $this->syncPrices($plan);
            }

            Plan::query()->whereNotIn('key', array_map(strval(...), array_keys($plans)))->update(['is_public' => false, 'is_default' => false]);

            return $counts;
        });

        $this->catalog->flush();

        return $counts;
    }

    private function syncPlan(string $key, int $position): Plan
    {
        /** @var array{sort?: int, public?: bool} $settings */
        $settings = $this->config->get("billing.plans.{$key}", []);

        return Plan::query()->updateOrCreate(['key' => $key], [
            'name' => $this->names($key),
            'sort' => (int) ($settings['sort'] ?? ($position + 1) * 10),
            'is_public' => (bool) ($settings['public'] ?? true),
            'is_default' => $key === (string) $this->config->get('plans.default'),
        ]);
    }

    /**
     * @param  array{features: array<string, bool>, limits: array<string, int|null>}  $definition
     */
    private function syncFeatures(Plan $plan, array $definition): int
    {
        $rows = [];

        foreach ($definition['features'] as $key => $allowed) {
            $rows[$key] = ['kind' => FeatureKind::Flag, 'value' => $allowed ? 1 : 0];
        }

        foreach ($definition['limits'] as $key => $max) {
            $rows[$key] = ['kind' => FeatureKind::Limit, 'value' => $max === null ? null : (int) $max];
        }

        foreach ($rows as $key => $row) {
            PlanFeature::query()->updateOrCreate(['plan_id' => $plan->id, 'key' => $key], $row);
        }

        PlanFeature::query()->where('plan_id', $plan->id)->whereNotIn('key', array_map(strval(...), array_keys($rows)))->delete();

        return count($rows);
    }

    private function syncPrices(Plan $plan): int
    {
        /** @var array<string, array<int, int>> $prices */
        $prices = $this->config->get("billing.prices.{$plan->key}", []);
        $currencies = (array) $this->config->get('billing.currencies', []);
        $periods = array_map(intval(...), (array) $this->config->get('billing.periods', []));
        $kept = [];

        foreach ($prices as $currency => $amounts) {
            if (! in_array($currency, $currencies, true)) {
                throw new InvalidArgumentException("Plan [{$plan->key}] has a price in [{$currency}], which config billing.currencies does not list.");
            }

            foreach ($amounts as $months => $amount) {
                if (! in_array((int) $months, $periods, true) || $amount < 0) {
                    throw new InvalidArgumentException("Plan [{$plan->key}] has a price for [{$months}] months in [{$currency}] that config billing.periods does not allow.");
                }

                $price = PlanPrice::query()->updateOrCreate(
                    ['plan_id' => $plan->id, 'currency' => $currency, 'period_months' => (int) $months],
                    ['amount' => (int) $amount, 'active' => true],
                );
                $kept[] = $price->id;
            }
        }

        PlanPrice::query()->where('plan_id', $plan->id)->whereNotIn('id', $kept)->update(['active' => false]);

        return count($kept);
    }

    /**
     * @return array<string, string>
     */
    private function names(string $key): array
    {
        $names = [];

        foreach (Locale::cases() as $locale) {
            $line = "billing.plans.{$key}.name";
            $names[$locale->value] = Lang::has($line, $locale->value, false) ? __($line, [], $locale->value) : ucfirst($key);
        }

        return $names;
    }
}
