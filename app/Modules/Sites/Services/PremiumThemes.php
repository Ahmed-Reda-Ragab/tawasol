<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Exceptions\PremiumThemeLocked;
use App\Modules\Sites\Models\Website;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * Who may choose a premium theme (P4-04): the current workspace when its plan includes
 * templates.premium. A website already on a premium theme keeps it (and keeps rendering it)
 * after the plan drops; only switching to one is refused.
 */
final class PremiumThemes
{
    public const string FEATURE = 'templates.premium';

    public function __construct(
        private readonly Entitlements $entitlements,
        private readonly CurrentWorkspace $current,
    ) {}

    public function unlocked(): bool
    {
        return $this->entitlements->for($this->current->require())->allows(self::FEATURE);
    }

    public function canChoose(Theme $theme, ?Website $website = null): bool
    {
        return ! $theme->premium || $website?->template_key === $theme->key || $this->unlocked();
    }

    /**
     * @throws PremiumThemeLocked
     */
    public function ensureCanChoose(Theme $theme, ?Website $website = null): void
    {
        if (! $this->canChoose($theme, $website)) {
            throw PremiumThemeLocked::for($theme->key);
        }
    }
}
