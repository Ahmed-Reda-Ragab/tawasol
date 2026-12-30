<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\FollowUpDue;

/**
 * The follow-ups due today or overdue in the current workspace, for the owner's dashboard
 * (P3-12). Follow-ups themselves arrive with P3-05 (next_follow_up_at on leads); until
 * then the binding answers that none are due, and the dashboard shows its empty state.
 * P3-05 replaces the binding in CrmServiceProvider and nothing else changes.
 */
interface FollowUps
{
    /**
     * The most urgent follow-ups due by the end of today, oldest due first.
     *
     * @return list<FollowUpDue>
     */
    public function due(int $limit = 5): array;

    /**
     * How many follow-ups are due by the end of today, overdue ones included.
     */
    public function dueCount(): int;

    /**
     * How many open follow-ups have passed their time.
     */
    public function overdueCount(): int;
}
