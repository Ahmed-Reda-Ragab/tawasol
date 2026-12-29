<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Enums\Locale;

/**
 * What the rest of the app may know about the current workspace (plan §12.5).
 *
 * The Workspace module builds it from its model; everything else reads it
 * through CurrentWorkspace and never touches the Workspace model.
 *
 * $beta: the workspace was created through the private beta (P2-16). Billing reads it to
 * choose the plan (Entitlements), so views never check it for features.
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
        public bool $beta = false,
    ) {}
}
