<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanPrice;
use App\Modules\Billing\Services\Discounts;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\PlanComparison;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The public pricing page (P4-12): the public plans from the plans tables, with their translated
 * features, priced in the currency (?currency=, EGP or USD) and period (?period=, 1, 3 or 12
 * months) chosen, and for a longer period the saving against paying month by month. The free
 * plan is shown too. Its buttons lead to sign-up, or to the billing plans page for someone
 * signed in. The launch discount (Q11), while it runs, comes off the prices, with the list
 * price struck through beside them.
 */
class PricingController extends Controller
{
    public function index(Request $request, PlanCatalog $catalog, PlanComparison $comparison, Discounts $discounts): View
    {
        $currencies = array_values(array_map(strval(...), (array) config('billing.currencies', [])));
        $periods = array_values(array_map(intval(...), (array) config('billing.periods', [])));

        $currency = $request->string('currency')->toString();
        $currency = in_array($currency, $currencies, true) ? $currency : ($currencies[0] ?? 'EGP');
        $period = $request->integer('period');
        $period = in_array($period, $periods, true) ? $period : ($periods[0] ?? 1);

        $plans = $catalog->publicPlans();
        $format = LocalizedFormatter::current();
        $percent = $discounts->launchPercent();
        $endsAt = $discounts->launchEndsAt();

        return view('pricing', [
            'plans' => $plans->map(fn (Plan $plan): array => $this->card($plan, $currency, $period, $format, $percent))->all(),
            'rows' => $comparison->rows($plans),
            'currencies' => $currencies,
            'periods' => $periods,
            'currency' => $currency,
            'period' => $period,
            'savings' => $this->bestSavings($plans, $currency, $periods),
            'launchDiscount' => $percent,
            'launchEndsAt' => $endsAt !== null ? $format->date($endsAt) : null,
            'signedIn' => $request->user() !== null,
        ]);
    }

    /**
     * One plan's card: its name, tagline, whether it is free, and its price for the choice.
     *
     * @return array{key: string, name: string, free: bool, price: string|null, listPrice: string|null, monthly: string|null, saving: int|null, sold: bool}
     */
    private function card(Plan $plan, string $currency, int $period, LocalizedFormatter $format, ?int $percent): array
    {
        $free = $plan->prices->where('active', true)->isEmpty();
        $price = $this->price($plan, $currency, $period);
        $amount = $price !== null ? Discounts::apply($price->amount, $percent) : 0;

        return [
            'key' => $plan->key,
            'name' => (string) $plan->getTranslation('name', app()->getLocale()),
            'free' => $free,
            'price' => $price !== null ? $format->money($amount, $price->currency) : null,
            'listPrice' => $price !== null && $percent !== null ? $format->money($price->amount, $price->currency) : null,
            'monthly' => $price !== null && $period > 1 ? $format->money(intdiv($amount, $period), $price->currency) : null,
            'saving' => $price !== null ? $this->saving($plan, $price) : null,
            'sold' => $free || $price !== null,
        ];
    }

    /**
     * How much cheaper the period is than paying month by month, in whole percent; null for a
     * month, or when the monthly price is missing or the period saves nothing.
     */
    private function saving(Plan $plan, PlanPrice $price): ?int
    {
        $monthly = $this->price($plan, $price->currency, 1);

        if ($price->period_months <= 1 || $monthly === null || $monthly->amount <= 0) {
            return null;
        }

        $percent = (int) floor(100 - ($price->amount * 100 / ($monthly->amount * $price->period_months)));

        return $percent > 0 ? $percent : null;
    }

    /**
     * The best saving of each period across the plans, for the period switch.
     *
     * @param  iterable<Plan>  $plans
     * @param  list<int>  $periods
     * @return array<int, int> months => percent, only periods that save something
     */
    private function bestSavings(iterable $plans, string $currency, array $periods): array
    {
        $best = [];

        foreach ($plans as $plan) {
            foreach ($periods as $months) {
                $price = $this->price($plan, $currency, $months);
                $saving = $price !== null ? $this->saving($plan, $price) : null;

                if ($saving !== null && $saving > ($best[$months] ?? 0)) {
                    $best[$months] = $saving;
                }
            }
        }

        return $best;
    }

    private function price(Plan $plan, string $currency, int $months): ?PlanPrice
    {
        return $plan->prices->first(static fn (PlanPrice $price): bool => $price->active && $price->currency === $currency && $price->period_months === $months);
    }
}
