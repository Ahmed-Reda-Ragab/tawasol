<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Enums\GatewayEventType;
use App\Modules\Billing\Gateways\FakeGateway;
use App\Modules\Billing\Gateways\Gateways;
use App\Modules\Billing\Models\Payment;
use App\Support\Localization\LocalizedFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The fake gateway's payment page (S16-04), for local work only: its Pay and Fail buttons
 * post signed webhook events to /billing/webhooks/fake from the browser, as a real gateway's
 * servers would, then come back to the payment. Not found in production.
 */
class FakeCheckoutController extends Controller
{
    public function show(Payment $payment, Gateways $gateways): View|RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        Gate::authorize('view', $payment);

        abort_unless($payment->gateway === FakeGateway::KEY, 404);

        if (! $payment->isPending()) {
            return to_route('billing.payments.show', $payment);
        }

        /** @var FakeGateway $gateway */
        $gateway = $gateways->get(FakeGateway::KEY);

        return view('billing.fake-checkout', [
            'payment' => $payment->load('plan'),
            'pay' => $gateway->event(GatewayEventType::PaymentSucceeded, [
                'reference' => $payment->reference,
                'subscription' => 'fake_sub_'.Str::lower(Str::random(12)),
                'charge' => 'fake_ch_'.Str::lower(Str::random(12)),
                'amount' => $payment->amount,
                'currency' => $payment->currency,
            ]),
            'fail' => $gateway->event(GatewayEventType::PaymentFailed, ['reference' => $payment->reference]),
            'webhookUrl' => route('billing.webhooks.store', FakeGateway::KEY),
            'header' => FakeGateway::SIGNATURE_HEADER,
            'format' => LocalizedFormatter::current(),
        ]);
    }
}
