<?php

declare(strict_types=1);

namespace App\Modules\Crm\DTOs;

use Carbon\CarbonImmutable;

/**
 * One follow-up on the dashboard (FollowUps): the lead to get back to, who it is from
 * (ready to show), when it was due, and whether that time has passed.
 * route('leads.show', $leadId) opens it.
 */
final readonly class FollowUpDue
{
    public function __construct(
        public string $leadId,
        public string $contactName,
        public CarbonImmutable $dueAt,
        public bool $overdue,
    ) {}
}
