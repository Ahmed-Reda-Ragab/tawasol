<?php

declare(strict_types=1);

namespace App\Modules\Profile\Contracts;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;

/**
 * Read access to the current workspace's profile, for other modules (Sites).
 */
interface ProfileReader
{
    /**
     * The profile in the given language, or null when the workspace has none yet.
     */
    public function current(Locale $locale): ?ProfileCard;
}
