<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Enums\Locale;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Gateways\CheckoutRequest;
use App\Modules\Billing\Gateways\CheckoutSession;
use App\Modules\Billing\Gateways\Gateways;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\FounderDiscounts;
use App\Modules\Billing\Services\PaymentSettlement;

/**
 * The owner checks out a plan for a currency and period (S16-07): a pending payment at the
 * plan's price, taken by the configured gateway (config billing.gateway). Ordering the same
 * thing again while it is still pending reuses that payment, so a manual transfer keeps one
 * reference code. A workspace with a founder discount (P4-14) pays the price less its percent;
 * the payment keeps the list price and the percent.
 */
final class StartCheckout
{
    public function __construct(
        private readonly Gateways $gateways,
        private readonly FounderDiscounts $discounts,
    ) {}

    /**
     * @return array{payment: Payment, session: CheckoutSession}
     *
     * @throws BillingActionRefused when the plan is not sold in that currency and period
     */
    public function handle(Plan $plan, string $currency, int $months): array
    {
        $price = $plan->is_public ? $plan->priceFor($currency, $months) : null;

        if ($price === null) {
            throw BillingActionRefused::notForSale();
        }

        $gateway = $this->gateways->checkout();
        $percent = $this->discounts->current()['percent'] ?? null;
        $amount = $percent === null ? $price->amount : FounderDiscounts::apply($price->amount, $percent);

        $payment = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->where('gateway', $gateway->key())
            ->where('plan_id', $plan->id)
            ->where('currency', $currency)
            ->where('period_months', $months)
            ->where('amount', $amount)
            ->latest()
            ->first();

        $payment ??= Payment::query()->create([
            'plan_id' => $plan->id,
            'amount' => $amount,
            'list_amount' => $percent === null ? null : $price->amount,
            'discount_percent' => $percent,
            'currency' => $currency,
            'period_months' => $months,
            'billing_mode' => $gateway->billingMode(),
            'status' => PaymentStatus::Pending,
            'gateway' => $gateway->key(),
            'reference' => PaymentSettlement::newReference(),
        ]);

        return ['payment' => $payment, 'session' => $this->session($payment)];
    }

    /**
     * What the payment's gateway shows or where it sends the owner to pay a pending payment.
     */
    public function session(Payment $payment): CheckoutSession
    {
        return $this->gateways->get($payment->gateway)->createCheckout(new CheckoutRequest(
            paymentId: $payment->id,
            reference: $payment->reference,
            plan: $payment->plan->key,
            amount: $payment->amount,
            currency: $payment->currency,
            months: $payment->period_months,
            locale: Locale::current(),
            returnUrl: route('billing.payments.show', $payment),
        ));
    }
}
