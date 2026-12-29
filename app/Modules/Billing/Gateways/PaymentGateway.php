<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Http\Request;

/**
 * A way to take payments (plan §9.4, S16-04). The real gateway waits for the founder's choice
 * (open question Q4); it will be one more class here, registered in Gateways. Until then:
 * ManualGateway (bank transfer, InstaPay or a wallet, confirmed by staff) and FakeGateway
 * (local work and tests only).
 */
interface PaymentGateway
{
    /**
     * The name in config billing.gateway, in payments.gateway and in the webhook address.
     */
    public function key(): string;

    /**
     * Recurring when the gateway charges a saved card every period; prepaid for one-time payments.
     */
    public function billingMode(): BillingMode;

    /**
     * Starts paying the pending payment: where to send the owner, or the instructions to show.
     */
    public function createCheckout(CheckoutRequest $request): CheckoutSession;

    /**
     * Whether the webhook really comes from the gateway (its signature or secret).
     */
    public function verifyWebhook(Request $request): bool;

    /**
     * The verified webhook as a gateway-neutral event.
     */
    public function parseEvent(Request $request): GatewayEvent;

    /**
     * Stops a recurring subscription at the gateway, so it is not charged again.
     */
    public function cancel(Subscription $subscription): void;
}
