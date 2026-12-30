<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Models\Plan;
use App\Support\Localization\LocalizedFormatter;

/**
 * What each plan includes, as the plans page (S16-07) and the public pricing page (P4-12)
 * compare them: one row per limit, then per feature, with each plan's value as text in the
 * current language. Features and limits not built yet (config billing.unlisted_features) are left out,
 * so no page sells them.
 */
final class PlanComparison
{
    public function __construct(private readonly PlanCatalog $catalog) {}

    /**
     * @param  iterable<Plan>  $plans
     * @return list<array{key: string, kind: string, label: string, values: array<string, array{text: string, included: bool}>}>
     */
    public function rows(iterable $plans): array
    {
        $format = LocalizedFormatter::current();
        $definitions = [];

        foreach ($plans as $plan) {
            $definitions[$plan->key] = $this->catalog->definition($plan->key);
        }

        $first = reset($definitions);

        if ($first === false) {
            return [];
        }

        $rows = [];
        $unlisted = (array) config('billing.unlisted_features', []);

        foreach (array_keys($first['limits']) as $key) {
            if (in_array($key, $unlisted, true)) {
                continue;
            }

            $name = str_replace('.', '_', $key);
            $values = [];

            foreach ($definitions as $planKey => $definition) {
                $limit = array_key_exists($key, $definition['limits']) ? $definition['limits'][$key] : 0;
                $values[$planKey] = [
                    'text' => $limit === null
                        ? __('billing.feature_values.unlimited')
                        : __(trans()->has('billing.feature_values.'.$name) ? 'billing.feature_values.'.$name : 'billing.feature_values.default', ['value' => $format->number($limit)]),
                    'included' => $limit === null || $limit > 0,
                ];
            }

            $rows[] = ['key' => $key, 'kind' => 'limit', 'label' => __('billing.features.'.$name), 'values' => $values];
        }

        foreach (array_keys($first['features']) as $key) {
            if (in_array($key, $unlisted, true)) {
                continue;
            }

            $values = [];

            foreach ($definitions as $planKey => $definition) {
                $included = ($definition['features'][$key] ?? false) === true;
                $values[$planKey] = ['text' => __($included ? 'billing.feature_values.included' : 'billing.feature_values.not_included'), 'included' => $included];
            }

            $rows[] = ['key' => $key, 'kind' => 'feature', 'label' => __('billing.features.'.str_replace('.', '_', $key)), 'values' => $values];
        }

        return $rows;
    }
}
