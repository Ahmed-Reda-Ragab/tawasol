<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * The workspace already has as many published websites as its plan allows
 * (websites.published.max), so another one cannot go online.
 */
final class PublishedWebsiteLimitReached extends RuntimeException
{
    public static function create(): self
    {
        return new self('The workspace has reached its plan limit for published websites.');
    }
}
