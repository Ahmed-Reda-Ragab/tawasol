<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A subscription ended without being renewed (P4-03): the trial ran out, the grace period
 * passed, or a canceled subscription reached the end of its period. The workspace is now on
 * the beta or the default plan. Dispatched after commit.
 */
final readonly class SubscriptionExpired implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $workspaceId,
        public string $subscriptionId,
        public string $plan,
    ) {}
}
