<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Billing\Actions\CancelSubscription;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Services\PlanCatalog;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cancelling the subscription from the billing page's confirm dialog (S16-07): it is not
 * renewed, and the plan stays until the end of the paid period.
 */
class SubscriptionController extends Controller
{
    public function destroy(Request $request, CancelSubscription $cancel, PlanCatalog $catalog): RedirectResponse
    {
        /** @var User $owner */
        $owner = $request->user();

        try {
            $subscription = $cancel->handle($owner);
        } catch (BillingActionRefused $refused) {
            return to_route('billing.index')->with('error', $refused->message());
        }

        if (! $subscription->givesPlan() || $subscription->current_period_end === null) {
            return to_route('billing.index')->with('status', __('billing.status_messages.canceled_now'));
        }

        return to_route('billing.index')->with('status', __('billing.status_messages.canceled', [
            'plan' => $catalog->name($subscription->plan->key),
            'date' => LocalizedFormatter::current()->date($subscription->current_period_end),
        ]));
    }
}
