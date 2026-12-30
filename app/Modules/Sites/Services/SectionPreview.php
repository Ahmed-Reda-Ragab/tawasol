<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Sites\DTOs\AppointmentSettings;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;

/**
 * The editor's live preview before saving (P2-01): one section drawn from the owner's
 * unsaved form, in the website's theme and saved style and in one of its languages,
 * exactly as the draft preview (websites.preview) would draw it once saved.
 *
 * The changes are applied to a copy of the section (SectionChanges, as a save does), and
 * the whole page is rendered around it, so the section gets the same anchor (gallery-2)
 * and its images come from the same preload. Nothing is stored.
 */
final class SectionPreview
{
    public function __construct(
        private readonly SectionChanges $changes,
        private readonly SectionRenderer $renderer,
        private readonly SiteThemeResolver $themes,
        private readonly ProfileReader $profiles,
    ) {}

    /**
     * The section's HTML, or an empty string when the page would not show it (hidden, or
     * nothing to show yet).
     *
     * @param  array{content?: array<string, mixed>, variant?: string, in_menu?: bool, tone?: SectionTone, is_visible?: bool}  $changes  validated input
     */
    public function render(Website $website, PageSection $section, array $changes, Locale $locale): string
    {
        $draft = clone $section;
        $this->changes->apply($website, $draft, $changes);

        $sections = PageSection::query()
            ->where('page_id', $section->page_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (PageSection $stored): PageSection => $stored->id === $draft->id ? $draft : $stored)
            ->all();

        $theme = $this->themes->for($website);
        $site = new SiteContext($locale, $this->profiles->current($locale), preview: true, appointments: AppointmentSettings::fromSettings($website->settings)->enabled, websiteId: $website->id);

        foreach ($this->renderer->renderSections($theme->key, $sections, $site) as $rendered) {
            if ($rendered->sectionId === $section->id) {
                return $rendered->html->toHtml();
            }
        }

        return '';
    }
}
