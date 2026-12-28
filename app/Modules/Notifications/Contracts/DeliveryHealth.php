<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

use DateTimeInterface;

/**
 * Delivery figures across every workspace, for Tawasol staff (the admin area
 * and monitoring). Never use it in owner-facing code.
 */
interface DeliveryHealth
{
    /**
     * How many deliveries failed for good since the given time.
     */
    public function failedSince(DateTimeInterface $since): int;
}
