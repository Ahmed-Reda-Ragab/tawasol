<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Actions\StartCheckout;
use App\Modules\Billing\Models\Payment;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * One payment (S16-07): how to pay it while it is pending (the manual instructions and the
 * reference code, or the gateway's payment page), else whether it was paid, with the receipt.
 */
class PaymentController extends Controller
{
    public function show(Payment $payment, StartCheckout $checkout): View
    {
        Gate::authorize('view', $payment);

        return view('billing.payments.show', [
            'payment' => $payment->load('plan'),
            'session' => $payment->isPending() ? $checkout->session($payment) : null,
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
