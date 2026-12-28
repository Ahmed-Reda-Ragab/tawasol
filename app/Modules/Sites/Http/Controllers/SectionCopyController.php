<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\DuplicateSection;
use App\Modules\Sites\Http\Controllers\Concerns\RespondsWithSection;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionLabels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Duplicates a section right after the original; the copy becomes the selected section.
 */
class SectionCopyController extends Controller
{
    use RespondsWithSection;

    public function store(Request $request, Website $website, PageSection $section, DuplicateSection $duplicate, SectionLabels $labels): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $copy = $duplicate->handle($section);

        return $this->sectionResponse($request, $website, $copy, __('editor.status.duplicated', [
            'section' => $labels->sectionName($section, $website->default_locale),
        ]), 'sections');
    }
}
