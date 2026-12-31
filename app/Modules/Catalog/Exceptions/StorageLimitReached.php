<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Exceptions;

use RuntimeException;

/**
 * The service's new image would take the workspace past its plan's storage (storage.mb).
 */
final class StorageLimitReached extends RuntimeException
{
    public static function create(): self
    {
        return new self('The upload would exceed the workspace\'s plan storage.');
    }
}
