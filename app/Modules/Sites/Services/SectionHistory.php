<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Enums\SectionChange;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\SectionRevision;

/**
 * The editor's undo history (P2-01): a short stack of changes per website, newest on top.
 *
 * Every section action remembers, inside its own transaction, just what taking it back
 * needs: the section as it was (an edit, a show or hide, a delete) or the page's order
 * before (a move, an add, a copy, a delete). Undo always takes the newest change back,
 * so each entry only restores the part it changed and the entries never contradict
 * each other. Autosave saves a section every few seconds while the owner types: saves of
 * the same section within MERGE_SECONDS of the first one are one change, so one undo
 * takes back that burst instead of the last second of typing.
 */
final class SectionHistory
{
    /**
     * How many changes a website keeps; older ones can no longer be undone.
     */
    public const int KEEP = 20;

    /**
     * How long after its first save an edit keeps absorbing the next saves of the same section.
     */
    public const int MERGE_SECONDS = 30;

    /**
     * The parts of a section that an edit or a delete can change, as stored.
     *
     * @return array{type: string, variant: string, schema_version: int, content: array<string, array<string, mixed>>, binding: array<string, mixed>|null, settings: array<string, mixed>|null, is_visible: bool, sort_order: int}
     */
    public function stateOf(PageSection $section): array
    {
        return [
            'type' => $section->type,
            'variant' => $section->variant,
            'schema_version' => $section->schema_version,
            'content' => $section->content,
            'binding' => $section->binding,
            'settings' => $section->settings,
            'is_visible' => $section->is_visible,
            'sort_order' => $section->sort_order,
        ];
    }

    /**
     * A save of the section's content or look, or (visibilityOnly) a show or hide.
     *
     * @param  array<string, mixed>  $before  stateOf() the section before the save
     */
    public function rememberUpdate(PageSection $section, array $before, bool $visibilityOnly = false): void
    {
        $change = $visibilityOnly ? SectionChange::Visibility : SectionChange::Updated;
        $latest = $this->latest($section->website_id);

        if ($change === SectionChange::Updated
            && $latest?->change === SectionChange::Updated
            && $latest->section_id === $section->id
            && $latest->created_at?->gte(now()->subSeconds(self::MERGE_SECONDS))) {
            $latest->touch();

            return;
        }

        $this->push($section, $change, $before, null);
    }

    /**
     * @param  list<string>  $orderBefore  the page's section ids before the move
     */
    public function rememberMove(PageSection $section, array $orderBefore): void
    {
        $this->push($section, SectionChange::Moved, null, $orderBefore);
    }

    /**
     * A new section, added or copied.
     *
     * @param  list<string>  $orderBefore  the page's section ids before it came
     */
    public function rememberAddition(PageSection $section, array $orderBefore, SectionChange $change = SectionChange::Added): void
    {
        $this->push($section, $change, null, $orderBefore);
    }

    /**
     * @param  list<string>  $orderBefore  the page's section ids with the section still in place
     */
    public function rememberRemoval(PageSection $section, array $orderBefore): void
    {
        $this->push($section, SectionChange::Removed, $this->stateOf($section), $orderBefore);
    }

    /**
     * The change an undo would take back now, or null when there is none.
     */
    public function latest(string $websiteId): ?SectionRevision
    {
        return SectionRevision::query()->where('website_id', $websiteId)->orderByDesc('id')->first();
    }

    /**
     * The section a change is about: the stored one, or the deleted one as it was (not stored).
     */
    public function sectionOf(SectionRevision $revision): ?PageSection
    {
        $section = PageSection::query()->where('website_id', $revision->website_id)->find($revision->section_id);

        if ($section !== null || $revision->state === null) {
            return $section;
        }

        $deleted = new PageSection($revision->state);
        $deleted->id = $revision->section_id;
        $deleted->website_id = $revision->website_id;
        $deleted->page_id = $revision->page_id;

        return $deleted;
    }

    /**
     * @param  array<string, mixed>|null  $state
     * @param  list<string>|null  $order
     */
    private function push(PageSection $section, SectionChange $change, ?array $state, ?array $order): void
    {
        $revision = new SectionRevision([
            'section_id' => $section->id,
            'change' => $change,
            'state' => $state,
            'page_order' => $order,
        ]);
        $revision->website_id = $section->website_id;
        $revision->page_id = $section->page_id;
        $revision->save();

        $older = array_slice(SectionRevision::query()
            ->where('website_id', $section->website_id)
            ->orderByDesc('id')
            ->pluck('id')
            ->all(), self::KEEP);

        if ($older !== []) {
            SectionRevision::query()->whereKey($older)->delete();
        }
    }
}
