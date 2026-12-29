<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\SectionChange;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\SectionRevision;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Takes back the newest change to a website's sections (P2-01) and forgets it, so the
 * next undo reaches the change before:
 *
 * - an edit or a show/hide: the section's content, look and visibility as they were;
 * - a move: the page's order as it was;
 * - an add or a copy: the new section is deleted again;
 * - a delete: the section comes back under its own id, in its place.
 */
final class UndoSectionChange
{
    /**
     * The parts of a section an edit restores. Its type and place stay.
     */
    private const array EDITED = ['variant', 'schema_version', 'content', 'binding', 'settings', 'is_visible'];

    public function __construct(private readonly SectionOrder $order) {}

    /**
     * Null when there is nothing to undo. Otherwise the change taken back and its section:
     * the stored section, or the deleted one (not stored) after undoing an add or a copy.
     * The section is null when the change no longer fits the page (it was forgotten anyway).
     *
     * @return array{change: SectionChange, section: PageSection|null}|null
     */
    public function handle(Website $website): ?array
    {
        return DB::transaction(function () use ($website): ?array {
            $revision = SectionRevision::query()
                ->where('website_id', $website->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($revision === null) {
                return null;
            }

            $revision->delete();

            $section = match ($revision->change) {
                SectionChange::Updated, SectionChange::Visibility => $this->restoreState($revision),
                SectionChange::Moved => $this->restoreOrder($revision),
                SectionChange::Added, SectionChange::Duplicated => $this->removeAgain($revision),
                SectionChange::Removed => $this->bringBack($revision),
            };

            return ['change' => $revision->change, 'section' => $section];
        });
    }

    private function restoreState(SectionRevision $revision): ?PageSection
    {
        $section = $this->find($revision);

        if ($section === null || $revision->state === null) {
            return null;
        }

        $section->forceFill(Arr::only($revision->state, self::EDITED))->save();

        return $section;
    }

    private function restoreOrder(SectionRevision $revision): ?PageSection
    {
        $this->reorder($revision);

        return $this->find($revision)?->refresh();
    }

    private function removeAgain(SectionRevision $revision): ?PageSection
    {
        $section = $this->find($revision);

        if ($section === null) {
            return null;
        }

        $section->delete();
        $this->reorder($revision);

        return $section;
    }

    private function bringBack(SectionRevision $revision): ?PageSection
    {
        if ($revision->state === null || PageSection::query()->whereKey($revision->section_id)->exists()) {
            return null;
        }

        $section = new PageSection(Arr::only($revision->state, ['type', ...self::EDITED, 'sort_order']));
        $section->id = $revision->section_id;
        $section->website_id = $revision->website_id;
        $section->page_id = $revision->page_id;
        $section->save();

        $this->reorder($revision);

        return $section->refresh();
    }

    /**
     * Puts the page back in the remembered order. Sections that are not in it any more are
     * left out, and sections it does not know (none, while every change is remembered) follow.
     */
    private function reorder(SectionRevision $revision): void
    {
        $current = $this->order->ids($revision->page_id);
        $remembered = array_values(array_filter($revision->page_order ?? [], static fn (string $id): bool => in_array($id, $current, true)));

        $this->order->save([...$remembered, ...array_values(array_diff($current, $remembered))]);
    }

    private function find(SectionRevision $revision): ?PageSection
    {
        return PageSection::query()->where('website_id', $revision->website_id)->find($revision->section_id);
    }
}
