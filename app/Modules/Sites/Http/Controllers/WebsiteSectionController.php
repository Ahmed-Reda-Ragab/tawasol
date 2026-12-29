<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Sites\Actions\AddSection;
use App\Modules\Sites\Actions\RemoveSection;
use App\Modules\Sites\Actions\UpdateSection;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Enums\SectionChange;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Http\Controllers\Concerns\RespondsWithSection;
use App\Modules\Sites\Http\Requests\StoreSectionRequest;
use App\Modules\Sites\Http\Requests\UpdateSectionRequest;
use App\Modules\Sites\Http\Resources\WebsiteImageResource;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\Publication;
use App\Modules\Sites\Services\SectionCompleteness;
use App\Modules\Sites\Services\SectionHistory;
use App\Modules\Sites\Services\SectionLabels;
use App\Modules\Sites\Services\SectionMenu;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The section editor (P1-07): the page's sections, the selected one's form and a
 * live preview. ?section= selects a section (the first by default) and ?panel= picks
 * the panel shown first on small screens, where the three panels are tabs.
 *
 * Opening the editor without either (from the website page) records editor_opened;
 * moving around inside it does not.
 *
 * The section list marks each section with the website's languages it misses required
 * text in ($incomplete, SectionCompleteness), the ones the pre-publish checks block on.
 */
class WebsiteSectionController extends Controller
{
    use RespondsWithSection;

    /** @var list<string> */
    public const array PANELS = ['sections', 'form', 'preview'];

    public function index(Request $request, Website $website, SectionRegistry $registry, SectionLabels $labels, SectionMenu $menu, ThemeRegistry $themes, Publication $publication, ProductEvents $events, SectionHistory $history, SectionCompleteness $completeness): View
    {
        Gate::authorize('view', $website);

        if (! $request->hasAny(['section', 'panel'])) {
            $events->record(ProductEvents::EDITOR_OPENED, ['website_id' => $website->id]);
        }

        /** @var Collection<int, PageSection> $sections */
        $sections = $website->pages()->with('sections')->first()->sections ?? new Collection;
        $selected = $sections->firstWhere('id', $request->string('section')->toString()) ?? $sections->first();
        $languages = $website->languages();
        $panel = $request->string('panel')->toString();

        return view('websites.editor', [
            'website' => $website,
            'sections' => $sections,
            'selected' => $selected,
            'selectedType' => $selected instanceof PageSection ? $registry->find($selected->type) : null,
            'catalog' => $this->catalog($registry, $website),
            'labels' => $labels,
            'menu' => $menu,
            'languages' => $languages,
            'incomplete' => $sections->mapWithKeys(static fn (PageSection $section): array => [
                $section->id => $completeness->incompleteLanguages($section, $languages),
            ])->all(),
            'panel' => in_array($panel, self::PANELS, true) ? $panel : ($request->has('section') ? 'form' : 'sections'),
            'previewUrls' => collect($languages)->mapWithKeys(static fn (Locale $locale): array => [
                $locale->value => route('websites.preview', ['website' => $website, 'embed' => 1, 'lang' => $locale->value]),
            ])->all(),
            'images' => $selected instanceof PageSection ? $this->libraryImages($request, $website, $selected) : [],
            'tone' => SectionTone::fromSetting($selected?->settings['tone'] ?? null),
            'swatches' => $this->toneSwatches($themes->findOrDefault($website->template_key)),
            'publication' => $publication->state($website, withChecks: false),
            'undo' => $this->undoOffer($website, $history, $labels),
        ]);
    }

    public function store(StoreSectionRequest $request, Website $website, AddSection $add, SectionLabels $labels): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $type = $request->sectionType();
        abort_if($type === null, 422);

        $section = $add->handle($website, $type, $request->string('variant')->toString(), $request->afterSection());

        return $this->sectionResponse($request, $website, $section, __('editor.status.added', ['section' => $labels->typeName($type->key())]), 'form');
    }

    public function update(UpdateSectionRequest $request, Website $website, PageSection $section, UpdateSection $update, SectionLabels $labels): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $website);

        $changes = $request->changes();
        $section = $update->handle($website, $section, $changes);
        $name = $labels->sectionName($section, $website->default_locale);

        if (array_keys($changes) === ['is_visible']) {
            $status = __($section->is_visible ? 'editor.status.shown' : 'editor.status.hidden', ['section' => $name]);

            return $this->sectionResponse($request, $website, $section, $status, 'sections');
        }

        return $this->sectionResponse($request, $website, $section, __('editor.status.saved', ['section' => $name]), 'form');
    }

    public function destroy(Request $request, Website $website, PageSection $section, RemoveSection $remove, SectionLabels $labels): Response|RedirectResponse
    {
        Gate::authorize('update', $website);

        $name = $labels->sectionName($section, $website->default_locale);
        $remove->handle($section);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return to_route('websites.sections.index', ['website' => $website, 'panel' => 'sections'])
            ->with('status', __('editor.status.deleted', ['section' => $name]));
    }

    /**
     * What the Undo button would take back, in words: "Undo moving “About”". Null when the
     * website has no change to undo.
     *
     * @return array{change: string, label: string}|null
     */
    private function undoOffer(Website $website, SectionHistory $history, SectionLabels $labels): ?array
    {
        $revision = $history->latest($website->id);
        $section = $revision === null ? null : $history->sectionOf($revision);

        if ($revision === null || $section === null) {
            return null;
        }

        $key = match ($revision->change) {
            SectionChange::Visibility => ($revision->state['is_visible'] ?? true) ? 'hide' : 'show',
            default => $revision->change->value,
        };

        return [
            'change' => $revision->change->value,
            'label' => __("editor.undo.labels.{$key}", ['section' => $labels->sectionName($section, $website->default_locale)]),
        ];
    }

    /**
     * The library images the section shows, as the image picker's JSON keyed by uuid,
     * so its widgets draw their thumbnails without asking the server.
     *
     * @return array<string, array<string, mixed>>
     */
    private function libraryImages(Request $request, Website $website, PageSection $section): array
    {
        $uuids = array_values(array_unique(array_filter(
            Arr::flatten($section->content ?? []),
            static fn (mixed $value): bool => is_string($value) && Str::isUuid($value),
        )));

        if ($uuids === []) {
            return [];
        }

        return $website->libraryImages()
            ->whereIn('uuid', $uuids)
            ->get()
            ->mapWithKeys(static fn (Media $media): array => [(string) $media->uuid => WebsiteImageResource::make($media)->toArray($request)])
            ->all();
    }

    /**
     * The background and text colour of each tone in the website's theme, for the
     * Look tab's swatches. The theme validated every colour, so they are safe to print.
     *
     * @return array<string, array{background: string, text: string, accent: string}>
     */
    private function toneSwatches(Theme $theme): array
    {
        $colors = $theme->colors;

        return [
            SectionTone::Default->value => ['background' => $colors['bg'], 'text' => $colors['ink'], 'accent' => $colors['primary']],
            SectionTone::Alt->value => ['background' => $colors['surface'], 'text' => $colors['ink'], 'accent' => $colors['primary']],
            SectionTone::Inverted->value => ['background' => $colors['ink'], 'text' => $colors['bg'], 'accent' => $colors['accent']],
            SectionTone::Brand->value => ['background' => $colors['primary'], 'text' => $colors['on-primary'], 'accent' => $colors['on-primary']],
        ];
    }

    /**
     * The types the picker offers, grouped by category in the category enum's order. Book
     * Appointment only while the website's appointments are on (P3-16).
     *
     * @return array<string, array{category: SectionCategory, types: list<SectionType>}>
     */
    private function catalog(SectionRegistry $registry, Website $website): array
    {
        $groups = [];
        $offered = StoreSectionRequest::offeredTypes($registry, $website);

        foreach (SectionCategory::cases() as $category) {
            $types = array_values(array_filter($offered, static fn (SectionType $type): bool => $type->category() === $category));

            if ($types !== []) {
                $groups[$category->value] = ['category' => $category, 'types' => $types];
            }
        }

        return $groups;
    }
}
