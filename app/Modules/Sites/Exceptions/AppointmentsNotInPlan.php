<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * The workspace's plan does not include appointment requests (appointments.requests).
 */
final class AppointmentsNotInPlan extends RuntimeException
{
    public static function create(): self
    {
        return new self('The plan does not include appointment requests.');
    }
}
