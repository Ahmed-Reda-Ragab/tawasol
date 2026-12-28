<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Models\PageSection;

/**
 * Whether a section is linked from the website menu (settings.in_menu, plan §5 "Anchors and menu").
 * Until the owner decides, the types the menu always listed stay in it.
 */
final class SectionMenu
{
    /**
     * The types in the menu by default: the fixed list websites had before the owner could choose.
     *
     * @var list<string>
     */
    public const array DEFAULT_TYPES = ['about', 'services', 'contact'];

    public function includes(PageSection $section): bool
    {
        $choice = $section->settings['in_menu'] ?? null;

        if ($choice !== null) {
            return filter_var($choice, FILTER_VALIDATE_BOOLEAN);
        }

        return in_array($section->type, self::DEFAULT_TYPES, true);
    }
}
