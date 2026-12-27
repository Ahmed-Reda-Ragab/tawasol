<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * The workspace already has as many websites as its plan allows (websites.max).
 */
final class WebsiteLimitReached extends RuntimeException
{
    public static function create(): self
    {
        return new self('The workspace has reached its plan limit for websites.');
    }
}
