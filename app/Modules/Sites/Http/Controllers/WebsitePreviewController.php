<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The owner's view of a website's draft (P1-06): signed in, inside the website's
 * workspace, never indexed or cached. ?lang= picks one of the website's languages.
 */
class WebsitePreviewController extends Controller
{
    public function __invoke(Request $request, Website $website, SectionRenderer $renderer, ProfileReader $profiles): Response
    {
        Gate::authorize('view', $website);

        $languages = $website->languages();
        $locale = Locale::tryFrom($request->string('lang')->toString());
        $locale = in_array($locale, $languages, true) ? $locale : $languages[0];

        $home = $website->pages()->with('sections')->first();
        $site = new SiteContext($locale, $profiles->current($locale), preview: true);

        return response()
            ->view('websites.preview', [
                'website' => $website,
                'locale' => $locale,
                'languages' => $languages,
                'title' => $home?->title[$locale->value] ?? $website->name,
                'body' => $renderer->renderPage($website->template_key, $home->sections ?? [], $site),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }
}
