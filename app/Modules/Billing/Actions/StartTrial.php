<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\SubscriptionLifecycle;

/**
 * Starts the free trial of the current workspace (S16-02): by its owner from the plans page,
 * once per workspace; or by staff from the admin area with a reason, even a second time.
 */
final class StartTrial
{
    public function __construct(
        private readonly SubscriptionLifecycle $lifecycle,
    ) {}

    /**
     * @throws BillingActionRefused when a plan is running, the trial was used, or the workspace is on the beta plan
     */
    public function handle(User $owner): Subscription
    {
        return $this->lifecycle->startTrial($this->id($owner));
    }

    /**
     * @throws BillingActionRefused when a plan is running
     */
    public function byStaff(User $staff, string $reason): Subscription
    {
        return $this->lifecycle->startTrial($this->id($staff), $reason, evenIfUsed: true);
    }

    private function id(User $user): int
    {
        return (int) $user->getKey();
    }
}
