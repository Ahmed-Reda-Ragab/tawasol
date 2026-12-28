<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers\Concerns;

use App\Modules\Sites\Http\Resources\SectionResource;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * How the editor's writes answer: the section as JSON for the editor's scripts
 * (201 when it was just created), or a redirect back to the editor with the section
 * selected and a status message, so every button also works without JavaScript.
 */
trait RespondsWithSection
{
    /**
     * @param  string  $panel  the editor panel to show on small screens: sections, form or preview
     */
    private function sectionResponse(Request $request, Website $website, PageSection $section, string $status, string $panel): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return SectionResource::make($section)->response($request);
        }

        return to_route('websites.sections.index', ['website' => $website, 'section' => $section->id, 'panel' => $panel])
            ->with('status', $status);
    }
}
