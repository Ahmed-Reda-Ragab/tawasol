<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The owner's view of a website's draft (P1-06): signed in, inside the website's
 * workspace, never indexed or cached.
 *
 * ?lang= picks one of the website's languages, ?theme= tries another theme on the
 * same content, and ?embed=1 drops the owner's bar (for the theme gallery's thumbnails).
 */
class WebsitePreviewController extends Controller
{
    public function __invoke(Request $request, Website $website, SectionRenderer $renderer, ProfileReader $profiles, ThemeRegistry $themes): Response
    {
        Gate::authorize('view', $website);

        $languages = $website->languages();
        $locale = Locale::tryFrom($request->string('lang')->toString());
        $locale = in_array($locale, $languages, true) ? $locale : $languages[0];

        $current = $themes->findOrDefault($website->template_key);
        $theme = $themes->find($request->string('theme')->toString()) ?? $current;

        $home = $website->pages()->with('sections')->first();
        $site = new SiteContext($locale, $profiles->current($locale), preview: true);

        return response()
            ->view('sites.page', [
                'theme' => $theme,
                'site' => $site,
                'websiteName' => $website->name,
                'sections' => $renderer->renderSections($theme->key, $home->sections ?? [], $site),
                'previewBar' => $request->boolean('embed') ? null : [
                    'website' => $website,
                    'languages' => $languages,
                    'locale' => $locale,
                    'theme' => $theme,
                    'currentTheme' => $current,
                ],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
