<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Sites\Http\Requests\UpdateSectionRequest;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionPreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The live preview before saving (P2-01). The editor posts the selected section's form,
 * as it would save it, while the owner types; this answers the section drawn from that
 * input, which the editor swaps into the preview frame. Validated and authorized like a
 * save, and never stored.
 *
 * ?lang= (or a lang field) picks one of the website's languages, the default otherwise.
 * Answers {data: {section_id, locale, html}}; html is empty when the page would not show
 * the section (hidden, or nothing to show).
 */
class SectionPreviewController extends Controller
{
    public function store(UpdateSectionRequest $request, Website $website, PageSection $section, SectionPreview $preview): JsonResponse
    {
        Gate::authorize('update', $website);

        $languages = $website->languages();
        $locale = Locale::tryFrom($request->string('lang')->toString());
        $locale = in_array($locale, $languages, true) ? $locale : $languages[0];

        return response()
            ->json(['data' => [
                'section_id' => $section->id,
                'locale' => $locale->value,
                'html' => $preview->render($website, $section, $request->changes(), $locale),
            ]])
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
