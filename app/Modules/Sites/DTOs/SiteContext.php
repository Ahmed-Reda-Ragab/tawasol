<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Profile\DTOs\ProfileCard;

/**
 * What every section of a rendered page shares: the language shown, the owner's
 * live profile, and whether this is the owner's draft preview.
 */
final readonly class SiteContext
{
    public function __construct(
        public Locale $locale,
        public ?ProfileCard $profile,
        public bool $preview = false,
    ) {}
}
