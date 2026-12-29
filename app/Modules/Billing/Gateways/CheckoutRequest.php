<?php

declare(strict_types=1);

namespace App\Modules\Billing\Gateways;

use App\Enums\Locale;

/**
 * What a gateway needs to take a pending payment: $amount is in minor units, $reference is
 * the code the owner quotes, and $returnUrl is where the owner comes back to.
 */
final readonly class CheckoutRequest
{
    public function __construct(
        public string $paymentId,
        public string $reference,
        public string $plan,
        public int $amount,
        public string $currency,
        public int $months,
        public Locale $locale,
        public string $returnUrl,
    ) {}
}
