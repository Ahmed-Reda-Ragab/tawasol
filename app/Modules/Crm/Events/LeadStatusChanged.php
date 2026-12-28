<?php

declare(strict_types=1);

namespace App\Modules\Crm\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A member moved a lead along the pipeline (plan §6.4). Dispatched after commit.
 * Carries ids and status values only.
 */
final readonly class LeadStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  string  $from  the previous status (new, contacted, qualified, won, lost…)
     * @param  string  $to  the new status
     */
    public function __construct(
        public string $leadId,
        public string $workspaceId,
        public string $from,
        public string $to,
        public int $actorId,
    ) {}
}
