<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Modules\Billing\Enums\GatewayEventType;

/**
 * A webhook in the app's terms: $id is the gateway's own event id (stored once), the payment
 * is found by $paymentReference and a recurring subscription by $subscriptionRef. $amount is
 * in minor units, for a renewal.
 */
final readonly class GatewayEvent
{
    /**
     * @param  array<string, mixed>  $payload  the event as the gateway sent it, kept for support
     */
    public function __construct(
        public string $id,
        public GatewayEventType $type,
        public array $payload,
        public ?string $paymentReference = null,
        public ?string $subscriptionRef = null,
        public ?string $gatewayRef = null,
        public ?int $amount = null,
        public ?string $currency = null,
    ) {}
}
