<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\SubscriptionLifecycle;

/**
 * The owner cancels the current workspace's subscription (S16-07): it stays usable until the
 * end of the paid period and is not renewed.
 */
final class CancelSubscription
{
    public function __construct(
        private readonly SubscriptionLifecycle $lifecycle,
    ) {}

    /**
     * @throws BillingActionRefused when there is no running paid subscription
     */
    public function handle(User $owner): Subscription
    {
        $subscription = Subscription::query()->current()->first() ?? throw BillingActionRefused::notCancelable();

        $this->lifecycle->cancel($subscription, (int) $owner->getKey());

        return $subscription->refresh();
    }
}
