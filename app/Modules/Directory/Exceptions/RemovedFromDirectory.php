<?php

declare(strict_types=1);

namespace App\Modules\Directory\Exceptions;

use RuntimeException;

/**
 * Staff took this website out of the directory; its owner cannot put it back.
 */
final class RemovedFromDirectory extends RuntimeException
{
    public static function create(): self
    {
        return new self('Staff removed this website from the directory.');
    }
}
