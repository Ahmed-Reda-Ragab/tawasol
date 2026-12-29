<?php

declare(strict_types=1);

namespace App\Modules\Crm\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A lead's follow-up time has come (P3-05): the owner is reminded (followup.due).
 * Raised once per lead and follow-up time by crm:follow-ups-due; a new time can be
 * raised again. Carries ids and the time only.
 */
final readonly class LeadFollowUpDue implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /**
     * @param  string  $dueAt  the follow-up time it was raised for, ISO 8601 in UTC
     */
    public function __construct(
        public string $leadId,
        public string $workspaceId,
        public string $dueAt,
    ) {}
}
