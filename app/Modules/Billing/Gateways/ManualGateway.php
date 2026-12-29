<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Models\Subscription;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use LogicException;

/**
 * Manual payments (S16-04): the checkout shows how to pay by bank transfer, InstaPay or a
 * mobile wallet (config billing.gateways.manual.methods, per language) with the payment's
 * reference code, and the payment stays pending until staff mark it paid in the admin area.
 * Prepaid only, and no webhooks.
 */
final class ManualGateway implements PaymentGateway
{
    public const string KEY = 'manual';

    public function __construct(
        private readonly Repository $config,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function billingMode(): BillingMode
    {
        return BillingMode::Prepaid;
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $instructions = [];

        foreach ((array) $this->config->get('billing.gateways.manual.methods', []) as $method => $texts) {
            $text = is_array($texts) ? ($texts[$request->locale->value] ?? reset($texts)) : $texts;

            if (is_string($text) && trim($text) !== '') {
                $instructions[(string) $method] = $text;
            }
        }

        return new CheckoutSession(instructions: $instructions);
    }

    public function verifyWebhook(Request $request): bool
    {
        return false;
    }

    public function parseEvent(Request $request): GatewayEvent
    {
        throw new LogicException('Manual payments have no webhooks.');
    }

    public function cancel(Subscription $subscription): void {}
}
