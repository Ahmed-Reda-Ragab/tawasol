<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\Website;
use InvalidArgumentException;

/**
 * Saves the owner's style for one theme (P1-08) in websites.theme, keyed by the theme,
 * so the style of every other theme stays for when the owner switches back.
 * No overrides clears the theme's entry: its defaults apply again.
 */
final class UpdateWebsiteStyle
{
    /**
     * @param  array<string, mixed>  $overrides  as Theme::withOverrides() takes them
     *
     * @throws InvalidArgumentException when an override does not validate; nothing is saved
     */
    public function handle(Website $website, Theme $theme, array $overrides): void
    {
        $theme->withOverrides($overrides);

        $styles = $website->theme ?? [];
        unset($styles[$theme->key]);

        if ($overrides !== []) {
            $styles[$theme->key] = $overrides;
        }

        $website->update(['theme' => $styles === [] ? null : $styles]);
    }
}
