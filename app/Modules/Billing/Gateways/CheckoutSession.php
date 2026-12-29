<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

/**
 * Where the checkout goes next: the gateway's page ($redirectUrl), or payment instructions to
 * show on the payment page ($instructions: method key => text, in the owner's language).
 */
final readonly class CheckoutSession
{
    /**
     * @param  array<string, string>  $instructions
     */
    public function __construct(
        public ?string $redirectUrl = null,
        public array $instructions = [],
    ) {}
}
