<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A payment was paid (P4-06), through the gateway or confirmed by staff, and its
 * subscription started or extended. $amount is in minor units. Dispatched after commit.
 */
final readonly class PaymentReceived implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $workspaceId,
        public string $paymentId,
        public string $plan,
        public int $amount,
        public string $currency,
        public string $receiptNumber,
    ) {}
}
