<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionChanges;
use App\Modules\Sites\Services\SectionHistory;
use Illuminate\Support\Facades\DB;

/**
 * Saves the changes the owner made to one section. Only the given parts change,
 * so the list can hide a section without sending its content.
 */
final class UpdateSection
{
    public function __construct(
        private readonly SectionChanges $changes,
        private readonly SectionHistory $history,
    ) {}

    /**
     * Applies the changes (SectionChanges), saves them and remembers the section as it
     * was, so the editor can undo them (SectionHistory). A save that changes nothing is
     * not remembered.
     *
     * @param  array{content?: array<string, mixed>, variant?: string, in_menu?: bool, tone?: SectionTone, is_visible?: bool, binding?: array<string, mixed>}  $changes  validated input
     */
    public function handle(Website $website, PageSection $section, array $changes): PageSection
    {
        return DB::transaction(function () use ($website, $section, $changes): PageSection {
            $before = $this->history->stateOf($section);
            $this->changes->apply($website, $section, $changes);

            if ($section->isDirty()) {
                $this->history->rememberUpdate($section, $before, array_keys($changes) === ['is_visible']);
                $section->save();
            }

            return $section;
        });
    }
}
