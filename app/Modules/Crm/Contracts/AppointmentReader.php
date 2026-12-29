<?php

declare(strict_types=1);

namespace App\Modules\Crm\Contracts;

use App\Modules\Crm\DTOs\AppointmentSummary;

/**
 * Read access to one appointment request for other modules (Notifications), which never
 * read the CRM's models. Reads in the current workspace only.
 */
interface AppointmentReader
{
    /**
     * The appointment with this id, or null when it does not exist in the current workspace.
     */
    public function summary(string $appointmentId): ?AppointmentSummary;
}
