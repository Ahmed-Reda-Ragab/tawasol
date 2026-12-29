<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\LeadSummary;

/**
 * Read access to one lead for other modules (Notifications), which never read
 * the CRM's models. Reads in the current workspace only.
 */
interface LeadReader
{
    /**
     * The lead with this id, or null when it does not exist (or was deleted)
     * in the current workspace.
     */
    public function summary(string $leadId): ?LeadSummary;
}
