<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\EffectivePlans;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The plans page (S16-07): the public plans side by side, read from the plans tables with
 * their translated features, priced in the currency and period chosen, with the checkout
 * button of each, and the free trial while the workspace may still start it.
 */
class PlanController extends Controller
{
    public function index(Request $request, CurrentWorkspace $current, PlanCatalog $catalog, EffectivePlans $plans, Entitlements $entitlements): View
    {
        $workspace = $current->require();
        $currencies = array_values(array_map(strval(...), (array) config('billing.currencies', [])));
        $periods = array_values(array_map(intval(...), (array) config('billing.periods', [])));

        $currency = $request->string('currency')->toString();
        $currency = in_array($currency, $currencies, true) ? $currency : (in_array($workspace->currency, $currencies, true) ? $workspace->currency : ($currencies[0] ?? 'EGP'));
        $period = $request->integer('period');
        $period = in_array($period, $periods, true) ? $period : ($periods[0] ?? 1);

        $subscription = Subscription::query()->current()->first();
        $currentPlan = $entitlements->for($workspace)->plan;
        $public = $catalog->publicPlans();
        $trialPlan = $catalog->find((string) config('billing.trial.plan', 'pro'));
        $canTrial = $trialPlan !== null
            && ($subscription === null || ! $subscription->givesPlan())
            && ! Subscription::query()->whereNotNull('trial_ends_at')->exists()
            && ! $plans->onBetaPlan($workspace);

        return view('billing.plans', [
            'plans' => $public,
            'rows' => $this->comparison($public, $catalog),
            'currencies' => $currencies,
            'periods' => $periods,
            'currency' => $currency,
            'period' => $period,
            'currentPlan' => $currentPlan,
            'subscription' => $subscription?->givesPlan() === true ? $subscription : null,
            'trialPlan' => $canTrial ? $trialPlan : null,
            'trialDays' => (int) config('billing.trial.days', 14),
            'fallbackName' => $catalog->name($plans->fallbackFor($workspace)),
            'manual' => config('billing.gateway', 'manual') === 'manual',
            'format' => LocalizedFormatter::current(),
        ]);
    }

    /**
     * The comparison table: one row per limit, then per feature, with each plan's value as text.
     *
     * @param  iterable<Plan>  $plans
     * @return list<array{key: string, kind: string, label: string, values: array<string, array{text: string, included: bool}>}>
     */
    private function comparison(iterable $plans, PlanCatalog $catalog): array
    {
        $format = LocalizedFormatter::current();
        $definitions = [];

        foreach ($plans as $plan) {
            $definitions[$plan->key] = $catalog->definition($plan->key);
        }

        $first = reset($definitions);

        if ($first === false) {
            return [];
        }

        $rows = [];

        foreach (array_keys($first['limits']) as $key) {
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
