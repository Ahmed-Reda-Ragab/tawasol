<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\StartTrial;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The free trial button of the plans page (S16-02): once per workspace, without a payment.
 */
class TrialController extends Controller
{
    public function store(Request $request, StartTrial $trial, PlanCatalog $catalog): RedirectResponse
    {
        /** @var User $owner */
        $owner = $request->user();

        try {
            $subscription = $trial->handle($owner);
        } catch (BillingActionRefused $refused) {
            return to_route('billing.plans.index')->with('error', $refused->message());
        }

        return to_route('billing.index')->with('status', __('billing.status_messages.trial_started', [
            'plan' => $catalog->name($subscription->plan->key),
            'date' => $subscription->trial_ends_at !== null ? LocalizedFormatter::current()->date($subscription->trial_ends_at) : '',
        ]));
    }
}
