<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * The theme is premium and the workspace's plan does not include templates.premium.
 */
final class PremiumThemeLocked extends RuntimeException
{
    public static function for(string $theme): self
    {
        return new self("The theme [{$theme}] is premium and the workspace's plan does not include it.");
    }
}
