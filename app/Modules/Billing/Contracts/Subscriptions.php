<?php

declare(strict_types=1);

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\DTOs\SubscriptionSummary;
use App\Support\Tenancy\WorkspaceContext;

/**
 * Where a workspace stands with its plan (P4-03), read-only, for the owner's dashboard and
 * the admin area. Features and limits are asked of Entitlements, never derived from this.
 */
interface Subscriptions
{
    public function summaryFor(WorkspaceContext $workspace): SubscriptionSummary;
}
