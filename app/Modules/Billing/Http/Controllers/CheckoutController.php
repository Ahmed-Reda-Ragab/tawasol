<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\StartCheckout;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Http\Requests\StartCheckoutRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The checkout button of the plans page (S16-07): a pending payment, then the gateway's
 * payment page, or the payment's own page with the instructions for a manual payment.
 */
class CheckoutController extends Controller
{
    public function store(StartCheckoutRequest $request, StartCheckout $checkout): RedirectResponse
    {
        try {
            ['payment' => $payment, 'session' => $session] = $checkout->handle($request->plan(), $request->currency(), $request->months());
        } catch (BillingActionRefused $refused) {
            return to_route('billing.plans.index', ['currency' => $request->currency(), 'period' => $request->months()])->with('error', $refused->message());
        }

        if ($session->redirectUrl !== null) {
            return redirect()->away($session->redirectUrl);
        }

        return to_route('billing.payments.show', $payment)->with('status', __('billing.checkout.started'));
    }
}
