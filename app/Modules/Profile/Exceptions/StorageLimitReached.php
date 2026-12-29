<?php

declare(strict_types=1);

namespace App\Modules\Profile\Exceptions;

use RuntimeException;

/**
 * The project's new images would take the workspace past its plan's storage (storage.mb).
 */
final class StorageLimitReached extends RuntimeException
{
    public static function create(): self
    {
        return new self('The upload would exceed the workspace\'s plan storage.');
    }
}
