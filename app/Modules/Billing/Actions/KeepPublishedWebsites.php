<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Models\User;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Models\PlanDowngrade;
use App\Modules\Billing\Services\Downgrades;

/**
 * The owner chooses which websites stay published when the plan drops (S16-06). The others
 * are unpublished when the downgrade is enforced, never deleted.
 */
final class KeepPublishedWebsites
{
    public function __construct(
        private readonly Downgrades $downgrades,
    ) {}

    /**
     * @param  list<string>  $websiteIds
     *
     * @throws BillingActionRefused when more websites are chosen than the new plan allows
     */
    public function handle(User $owner, PlanDowngrade $downgrade, array $websiteIds): void
    {
        $this->downgrades->choose($downgrade, $websiteIds, (int) $owner->getKey());
    }
}
