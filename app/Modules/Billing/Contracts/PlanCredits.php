<?php

declare(strict_types=1);

namespace App\Modules\Billing\Contracts;

/**
 * Free days on the paid plan of config billing.credit_plan, given to a workspace for
 * something other than a payment, such as inviting a colleague. Days that cannot be used
 * now (the workspace is on the beta plan, or on a subscription they cannot be added to) are
 * kept and used by the daily billing run once they can.
 */
interface PlanCredits
{
    /**
     * Gives the days once per source and key, however often it is called.
     *
     * @return bool whether the days are in use now; false when they are kept for later
     */
    public function give(string $workspaceId, int $days, string $source, string $sourceKey): bool;

    /**
     * The days the workspace has not used yet.
     */
    public function keptDays(string $workspaceId): int;
}
