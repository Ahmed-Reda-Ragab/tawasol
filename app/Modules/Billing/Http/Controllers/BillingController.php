<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Contracts\Subscriptions;
use App\Modules\Billing\DTOs\SubscriptionSummary;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\Discounts;
use App\Modules\Billing\Services\Downgrades;
use App\Modules\Billing\Services\EffectivePlans;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Contracts\View\View;

/**
 * The billing page (S16-07): the plan and its status with dates, the usage meters, payments
 * waiting for the money, the payment history with receipts, cancelling, and the launch
 * or founder discount (P4-14), whichever applies.
 */
class BillingController extends Controller
{
    private const int PER_PAGE = 20;

    public function index(CurrentWorkspace $current, Subscriptions $subscriptions, EffectivePlans $plans, PlanCatalog $catalog, Downgrades $downgrades, Discounts $discounts): View
    {
        $workspace = $current->require();
        $summary = $subscriptions->summaryFor($workspace);
        $subscription = Subscription::query()->current()->first();
        $format = LocalizedFormatter::current();

        return view('billing.index', [
            'summary' => $summary,
            'subscription' => $subscription,
            'statusLine' => $this->statusLine($summary, $subscription, $format),
            'fallbackName' => $catalog->name($plans->fallbackFor($workspace)),
            'pending' => Payment::query()->with('plan')->where('status', PaymentStatus::Pending)->latest()->get(),
            'payments' => Payment::query()->with('plan')->where('status', '!=', PaymentStatus::Pending)->latest()->paginate(self::PER_PAGE),
            'choice' => $downgrades->choice(),
            'launchDiscount' => $discounts->launchPercent(),
            'launchEndsAt' => $discounts->launchEndsAt(),
            'founderDiscount' => $discounts->founder(),
            'format' => $format,
        ]);
    }

    /**
     * One sentence on where the plan stands: when the trial or the period ends, renews or
     * lapses, or how long the beta plan lasts.
     */
    private function statusLine(SubscriptionSummary $summary, ?Subscription $subscription, LocalizedFormatter $format): string
    {
        $date = $summary->endsAt !== null ? $format->date($summary->endsAt) : '';

        if ($summary->beta) {
            $until = $this->betaUntil();

            return $until === null
                ? __('billing.index.beta', ['plan' => $summary->planName])
                : __('billing.index.beta_until', ['plan' => $summary->planName, 'date' => $format->date($until)]);
        }

        if ($subscription === null || ! $subscription->givesPlan()) {
            return __('billing.index.on_plan', ['plan' => $summary->planName]).' '.__('billing.index.free_intro');
        }

        return match ($subscription->status) {
            SubscriptionStatus::Trialing => __('billing.index.trial_ends', ['date' => $date]),
            SubscriptionStatus::Active => $subscription->isRecurring() ? __('billing.index.renews', ['date' => $date]) : __('billing.index.paid_until', ['date' => $date]),
            SubscriptionStatus::Canceled => __('billing.index.ends', ['date' => $date]),
            SubscriptionStatus::PastDue => __('billing.index.past_due'),
            SubscriptionStatus::Grace => __('billing.index.grace', ['plan' => $summary->planName, 'date' => $date]),
            SubscriptionStatus::Expired => __('billing.index.on_plan', ['plan' => $summary->planName]),
        };
    }

    private function betaUntil(): ?CarbonImmutable
    {
        $until = config('beta.pro_until');

        if (! is_string($until) || trim($until) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($until);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
