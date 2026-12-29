<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Exceptions\PremiumThemeLocked;
use App\Modules\Sites\Http\Requests\UpdateWebsiteThemeRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PremiumThemes;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The theme gallery (plan §5.2): every theme previewed with the owner's own content,
 * applied in one click. Sections are theme-agnostic, so switching never loses content.
 * A premium theme needs a plan with templates.premium (P4-04): the gallery marks it, and
 * choosing it without that plan shows the upgrade prompt.
 */
class WebsiteThemeController extends Controller
{
    public function index(Website $website, ThemeRegistry $themes, PremiumThemes $premium): View
    {
        Gate::authorize('view', $website);

        return view('websites.themes', [
            'website' => $website,
            'themes' => $themes->all(),
            'current' => $themes->findOrDefault($website->template_key),
            'premiumUnlocked' => $premium->unlocked(),
        ]);
    }

    public function update(UpdateWebsiteThemeRequest $request, Website $website, ThemeRegistry $themes, PremiumThemes $premium): RedirectResponse
    {
        Gate::authorize('update', $website);

        $theme = $themes->findOrDefault($request->string('theme')->toString());

        try {
            $premium->ensureCanChoose($theme, $website);
        } catch (PremiumThemeLocked) {
            return to_route('websites.themes', $website)
                ->with('error', __('websites.themes_page.locked_error'))
                ->with('upgrade', PremiumThemes::FEATURE);
        }

        $website->update(['template_key' => $theme->key]);

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.theme_applied', ['theme' => $theme->name()]));
    }
}
