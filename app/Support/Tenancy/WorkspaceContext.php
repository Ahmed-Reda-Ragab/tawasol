<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Enums\Locale;

/**
 * What the rest of the app may know about the current workspace (plan §12.5).
 *
 * The Workspace module builds it from its model; everything else reads it
 * through CurrentWorkspace and never touches the Workspace model.
 */
final readonly class WorkspaceContext
{
    public function __construct(
        public string $id,
        public string $name,
        public Locale $defaultLocale,
        public string $timezone,
        public string $country,
        public string $currency,
    ) {}
}
