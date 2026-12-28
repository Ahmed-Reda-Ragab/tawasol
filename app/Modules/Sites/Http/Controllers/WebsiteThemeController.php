<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Http\Requests\UpdateWebsiteThemeRequest;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The theme gallery (plan §5.2): every theme previewed with the owner's own content,
 * applied in one click. Sections are theme-agnostic, so switching never loses content.
 */
class WebsiteThemeController extends Controller
{
    public function index(Website $website, ThemeRegistry $themes): View
    {
        Gate::authorize('view', $website);

        return view('websites.themes', [
            'website' => $website,
            'themes' => $themes->all(),
            'current' => $themes->findOrDefault($website->template_key),
        ]);
    }

    public function update(UpdateWebsiteThemeRequest $request, Website $website, ThemeRegistry $themes): RedirectResponse
    {
        Gate::authorize('update', $website);

        $theme = $themes->findOrDefault($request->string('theme')->toString());
        $website->update(['template_key' => $theme->key]);

        return to_route('websites.show', $website)->with('status', __('websites.status_messages.theme_applied', ['theme' => $theme->name()]));
    }
}
