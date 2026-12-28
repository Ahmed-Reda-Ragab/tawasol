<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\MoveSection;
use App\Modules\Sites\Http\Controllers\Concerns\RespondsWithSection;
use App\Modules\Sites\Http\Requests\MoveSectionRequest;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionLabels;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Moves a section one place up or down (buttons, no drag-and-drop: D15).
 */
class SectionPositionController extends Controller
{
    use RespondsWithSection;

    public function update(MoveSectionRequest $request, Website $website, PageSection $section, MoveSection $move, SectionLabels $labels): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $move->handle($section, up: $request->movesUp());

        $status = __('editor.status.moved', [
            'section' => $labels->sectionName($section, $website->default_locale),
            'position' => intdiv($section->sort_order, SectionOrder::STEP),
            'total' => PageSection::query()->where('page_id', $section->page_id)->count(),
        ]);

        return $this->sectionResponse($request, $website, $section, $status, 'sections');
    }
}
