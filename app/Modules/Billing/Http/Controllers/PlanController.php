<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\Discounts;
use App\Modules\Billing\Services\EffectivePlans;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\PlanComparison;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The plans page (S16-07): the public plans side by side, read from the plans tables with
 * their translated features, priced in the currency and period chosen, with the checkout
 * button of each, the free trial while the workspace may still start it, and the launch
 * or founder discount (P4-14), whichever is bigger, taken off the prices.
 */
class PlanController extends Controller
{
    public function index(Request $request, CurrentWorkspace $current, PlanCatalog $catalog, PlanComparison $comparison, EffectivePlans $plans, Entitlements $entitlements, Discounts $discounts): View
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
            'rows' => $comparison->rows($public),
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
            'discountPercent' => $discounts->percent(),
            'launchDiscount' => $discounts->launchPercent(),
            'launchEndsAt' => $discounts->launchEndsAt(),
            'founderDiscount' => $discounts->founder(),
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
