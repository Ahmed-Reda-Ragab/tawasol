<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\UpdateWebsiteStyle;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\ButtonStyle;
use App\Modules\Sites\Enums\FooterLayout;
use App\Modules\Sites\Enums\HeaderLayout;
use App\Modules\Sites\Http\Requests\UpdateWebsiteStyleRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SiteThemeResolver;
use App\Modules\Sites\Themes\Themes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The style panel (P1-08): the owner's palette or custom colours, font pair and corner
 * style for the website's current theme, with a live preview. Saved per theme, so
 * switching themes and back keeps it; resetting clears it for the current theme only.
 *
 * Theme v1 (P2-08) adds the page chrome: the header arrangement, a sticky header, the
 * footer and the button style. $chrome holds the saved choices, $chromeDefaults the theme's.
 */
class WebsiteStyleController extends Controller
{
    public function edit(Website $website, SiteThemeResolver $themes): View
    {
        Gate::authorize('view', $website);

        $theme = $themes->base($website);
        $styled = $themes->for($website);
        $style = $website->styleFor($theme->key);
        $fontPairs = ['default' => $theme->fonts, ...array_filter($theme->fontPairs, fn (array $pair): bool => $pair !== $theme->fonts)];

        return view('websites.style', [
            'website' => $website,
            'theme' => $theme,
            'hasStyle' => $style !== [],
            'selected' => $this->selected($theme, $styled, $style),
            'fontPairs' => $fontPairs,
            'fontAliases' => array_values(array_unique(array_merge(...array_map(array_values(...), array_values($fontPairs))))),
            'fontNames' => Themes::FONTS,
            'chrome' => $styled->chrome(),
            'chromeDefaults' => $theme->chrome(),
            'headers' => HeaderLayout::cases(),
            'footers' => FooterLayout::cases(),
            'buttonStyles' => ButtonStyle::cases(),
        ]);
    }

    public function update(UpdateWebsiteStyleRequest $request, Website $website, UpdateWebsiteStyle $updateStyle): RedirectResponse
    {
        Gate::authorize('update', $website);

        $updateStyle->handle($website, $request->theme(), $request->overrides());

        return to_route('websites.style.edit', $website)->with('status', __('style.status.saved'));
    }

    public function destroy(Website $website, SiteThemeResolver $themes, UpdateWebsiteStyle $updateStyle): RedirectResponse
    {
        Gate::authorize('update', $website);

        $updateStyle->handle($website, $themes->base($website), []);

        return to_route('websites.style.edit', $website)->with('status', __('style.status.reset'));
    }

    /**
     * The panel's choices for the saved style; a choice the theme no longer offers shows as its default.
     *
     * @param  array<string, mixed>  $style
     * @return array{palette: string, primary: string, accent: string, font_pair: string, radius: string}
     */
    private function selected(Theme $theme, Theme $styled, array $style): array
    {
        $palette = match (true) {
            isset($style['colors']) => 'custom',
            is_string($style['palette'] ?? null) && isset($theme->palettes[$style['palette']]) => $style['palette'],
            default => 'default',
        };

        $fontPair = $style['font_pair'] ?? null;
        $radius = $style['radius'] ?? null;

        return [
            'palette' => $palette,
            'primary' => $styled->colors['primary'],
            'accent' => $styled->colors['accent'],
            'font_pair' => is_string($fontPair) && isset($theme->fontPairs[$fontPair]) && $theme->fontPairs[$fontPair] !== $theme->fonts ? $fontPair : 'default',
            'radius' => is_string($radius) && isset($theme->radii[$radius]) ? $radius : ($theme->radiusName() ?? Theme::RADII[1]),
        ];
    }
}
