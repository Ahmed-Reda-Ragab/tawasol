<?php

declare(strict_types=1);

namespace App\Modules\Platform\Contracts;

/**
 * What waits for staff review (P1-21), for the admin overview.
 */
interface ModerationQueue
{
    /**
     * How many abuse reports nobody has reviewed yet.
     */
    public function openReports(): int;
}
