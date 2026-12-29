<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A workspace started a subscription (P4-03): the free trial ($status trialing) or a paid
 * plan, new or replacing another. Dispatched after commit.
 */
final readonly class SubscriptionStarted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $workspaceId,
        public string $subscriptionId,
        public string $plan,
        public string $status,
    ) {}
}
