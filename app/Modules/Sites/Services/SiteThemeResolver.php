<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\Website;
use InvalidArgumentException;

/**
 * The one place a website page gets its Theme (P1-08): the theme from the registry,
 * dressed in the owner's style for it (websites.theme, keyed by theme). The preview
 * uses it, and so must anything else that renders a website page.
 */
final class SiteThemeResolver
{
    /**
     * The parts of a style that are applied, or skipped, together.
     */
    private const array PARTS = [['palette'], ['colors'], ['font_pair'], ['radius'], ['header'], ['sticky_header'], ['footer'], ['buttons']];

    public function __construct(private readonly ThemeRegistry $themes) {}

    /**
     * The theme the website's pages render with: $template when it names a registered theme
     * (the gallery's ?theme=), otherwise the website's own, in the style the owner saved for it.
     *
     * @param  array<string, mixed>|null  $style  overrides to show instead of the saved ones (the style panel's preview)
     */
    public function for(Website $website, ?string $template = null, ?array $style = null): Theme
    {
        $theme = $this->base($website, $template);

        return $this->dress($theme, $style ?? $website->styleFor($theme->key));
    }

    /**
     * The same theme with the theme's own defaults, without the owner's style.
     */
    public function base(Website $website, ?string $template = null): Theme
    {
        return ($template === null ? null : $this->themes->find($template)) ?? $this->themes->findOrDefault($website->template_key);
    }

    /**
     * Applies the overrides. A part that no longer validates, such as a palette the theme has
     * since dropped, is skipped on its own, so the page always renders and keeps the rest.
     *
     * @param  array<string, mixed>  $overrides
     */
    public function dress(Theme $theme, array $overrides): Theme
    {
        try {
            return $theme->withOverrides($overrides);
        } catch (InvalidArgumentException) {
            foreach (self::PARTS as $keys) {
                try {
                    $theme = $theme->withOverrides(array_intersect_key($overrides, array_flip($keys)));
                } catch (InvalidArgumentException) {
                    continue;
                }
            }

            return $theme;
        }
    }
}
