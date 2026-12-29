<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\UndoSectionChange;
use App\Modules\Sites\Enums\SectionChange;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionLabels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The editor's Undo button and Ctrl+Z (P2-01): takes back the newest change to the
 * website's sections and goes back to the editor, with the section it touched selected
 * (or, after undoing an add or a copy, the section that was selected: ?section=) and a
 * status message the editor reads out. JSON callers get {data: {change, section_id, message}}.
 */
class SectionUndoController extends Controller
{
    public function store(Request $request, Website $website, UndoSectionChange $undo, SectionLabels $labels): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $undone = $undo->handle($website);

        if ($undone === null || $undone['section'] === null) {
            $message = __($undone === null ? 'editor.undo.empty' : 'editor.undo.stale');

            return $request->expectsJson()
                ? response()->json(['message' => $message], Response::HTTP_CONFLICT)
                : to_route('websites.sections.index', ['website' => $website, 'panel' => 'sections'])->with('error', $message);
        }

        $change = $undone['change'];
        $section = $undone['section'];
        $message = $this->message($change, $section, $labels->sectionName($section, $website->default_locale));

        if ($request->expectsJson()) {
            return response()->json(['data' => ['change' => $change->value, 'section_id' => $section->id, 'message' => $message]]);
        }

        return to_route('websites.sections.index', [
            'website' => $website,
            'section' => $section->exists ? $section->id : $this->stillThere($website, $request->string('section')->toString()),
            'panel' => $change === SectionChange::Updated ? 'form' : 'sections',
        ])->with('status', $message);
    }

    private function message(SectionChange $change, PageSection $section, string $name): string
    {
        $key = match ($change) {
            SectionChange::Visibility => $section->is_visible ? 'shown' : 'hidden',
            default => $change->value,
        };

        return __("editor.undo.done.{$key}", ['section' => $name]);
    }

    /**
     * The section that was selected, while it is still one of the website's.
     */
    private function stillThere(Website $website, string $sectionId): ?string
    {
        return $sectionId !== '' && $website->sections()->whereKey($sectionId)->exists() ? $sectionId : null;
    }
}
