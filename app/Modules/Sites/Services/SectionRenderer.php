<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\RenderedSection;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Sections\FormSectionType;
use App\Modules\Sites\Sections\WhatsappSection;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Traits\Localizable;

/**
 * Renders stored sections with trusted Blade views (plan §5.6, §5.7). For (template, type, variant)
 * the theme's own view wins, else the shared one that only uses the theme tokens:
 *
 * 1. resources/views/sites/themes/{template}/sections/{type}/{variant}.blade.php
 * 2. resources/views/sites/sections/{type}/{variant}.blade.php
 *
 * A section that cannot be rendered safely (unknown type or variant, content newer
 * than the code, or no view at all) is skipped and logged, never shown raw.
 *
 * Every view receives $content, $settings, $site, $anchor (unique on the page),
 * $tone (a SectionTone value), $sectionId, and the type's own view data. A form section's
 * view also receives $form, its FormSchema (FormSchemas::forPage), for <x-sites.form>.
 *
 * Views are rendered in the page language, as a public page is, so a word that is not
 * content (the preview's upload placeholder) follows the page and not the dashboard.
 */
final class SectionRenderer
{
    use Localizable;

    /**
     * The section types in the site menu when a section has no in_menu setting.
     */
    public const array MENU_TYPES = ['about', 'services', 'contact'];

    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly ViewFactory $views,
        private readonly ImageSet $images,
        private readonly FormSchemas $forms,
    ) {}

    /**
     * The visible sections in their stored order, as one block of HTML.
     *
     * @param  iterable<PageSection>  $sections
     */
    public function renderPage(string $template, iterable $sections, SiteContext $site): HtmlString
    {
        return new HtmlString(implode('', array_map(
            static fn (RenderedSection $section): string => $section->html->toHtml(),
            $this->renderSections($template, $sections, $site),
        )));
    }

    /**
     * The visible sections in their stored order, each drawn separately so a theme
     * layout can arrange them. Sections that cannot be rendered, or render nothing, are left out.
     *
     * The first rendered section of a type is anchored at the type (gallery), the next
     * ones at gallery-2, gallery-3… A section that renders nothing does not use up a number.
     *
     * @param  iterable<PageSection>  $sections
     * @return list<RenderedSection>
     */
    public function renderSections(string $template, iterable $sections, SiteContext $site): array
    {
        $sections = is_array($sections) ? $sections : iterator_to_array($sections, false);
        $this->images->previewing($site->preview);
        $this->preloadImages($sections, $site);
        $site = $site->onPage(array_values(array_map(
            static fn (PageSection $section): string => $section->type,
            array_filter($sections, static fn (PageSection $section): bool => (bool) $section->is_visible),
        )));

        $rendered = [];
        $countByType = [];

        foreach ($sections as $section) {
            if (! $section->is_visible) {
                continue;
            }

            $count = $countByType[$section->type] ?? 0;
            $anchor = $count === 0 ? $section->type : $section->type.'-'.($count + 1);
            $html = $this->render($template, $section, $site, $anchor);

            if ($html === null || trim($html->toHtml()) === '') {
                continue;
            }

            $countByType[$section->type] = $count + 1;
            $type = $this->registry->find($section->type);

            $rendered[] = new RenderedSection(
                $section->type,
                $anchor,
                $html,
                $this->inMenu($section),
                $this->menuLabel($section, $site),
                (string) $section->id,
                $section->variant,
                $type instanceof WhatsappSection ? $type->link($this->contentFor($type, $section, $site), $site) : null,
            );
        }

        return $rendered;
    }

    /**
     * Loads every library image the visible sections use in one query, so each
     * <x-sites.image> in the views is answered from memory.
     *
     * @param  array<array-key, PageSection>  $sections
     */
    private function preloadImages(array $sections, SiteContext $site): void
    {
        $this->images->preload(array_map(
            static fn (PageSection $section): array => $section->contentFor($site->locale->value),
            array_values(array_filter($sections, static fn (PageSection $section): bool => $section->is_visible)),
        ));
    }

    /**
     * One section, anchored at $anchor (its type when not given).
     */
    public function render(string $template, PageSection $section, SiteContext $site, ?string $anchor = null): ?HtmlString
    {
        $type = $this->registry->find($section->type);

        $problem = match (true) {
            preg_match('/^[a-z0-9_-]+$/', $template) !== 1 => 'invalid template',
            ! $type instanceof SectionType => 'unknown type',
            ! in_array($section->variant, $type->variants(), true) => 'unknown variant',
            $section->schema_version > $type->schemaVersion() => 'content newer than its type',
            default => null,
        };

        $view = $problem === null ? $this->viewFor($template, $section) : null;

        if ($view === null) {
            Log::warning('Website section skipped: '.($problem ?? 'template has no view'), [
                'section_id' => $section->id,
                'website_id' => $section->website_id,
                'template' => $template,
                'type' => $section->type,
                'variant' => $section->variant,
                'schema_version' => $section->schema_version,
            ]);

            return null;
        }

        $content = $this->contentFor($type, $section, $site);
        $this->images->previewing($site->preview);

        return $this->withLocale($site->locale->value, fn (): HtmlString => new HtmlString($this->views->make($view, [
            ...$type->viewData($content, $section->binding, $site),
            ...($type instanceof FormSectionType ? ['form' => $this->forms->forPage($section, $site)] : []),
            'content' => $content,
            'settings' => $section->settings ?? [],
            'anchor' => $anchor ?? $section->type,
            'tone' => SectionTone::fromSetting($section->settings['tone'] ?? null)->value,
            'sectionId' => $section->id,
            'site' => $site,
        ])->render()));
    }

    /**
     * The theme's own view for the section, else the shared one, else null.
     */
    private function viewFor(string $template, PageSection $section): ?string
    {
        $candidates = [
            "sites.themes.{$template}.sections.{$section->type}.{$section->variant}",
            "sites.sections.{$section->type}.{$section->variant}",
        ];

        foreach ($candidates as $view) {
            if ($this->views->exists($view)) {
                return $view;
            }
        }

        return null;
    }

    /**
     * The section's field values in the page language, upgraded to its type's schema.
     *
     * @return array<string, mixed>
     */
    private function contentFor(SectionType $type, PageSection $section, SiteContext $site): array
    {
        $content = $section->contentFor($site->locale->value);

        if ($section->schema_version < $type->schemaVersion()) {
            $content = $type->upgrade($content, $section->schema_version);
        }

        return $content;
    }

    /**
     * settings.in_menu when the owner set it, else whether the type is in MENU_TYPES. A floating
     * section (the WhatsApp button) has no place in the page to link to, so it is never listed.
     */
    private function inMenu(PageSection $section): bool
    {
        if ($section->variant === 'floating') {
            return false;
        }

        $byDefault = in_array($section->type, self::MENU_TYPES, true);
        $setting = $section->settings['in_menu'] ?? null;

        if ($setting === null) {
            return $byDefault;
        }

        return filter_var($setting, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $byDefault;
    }

    /**
     * The section's title in the page language, else the menu word for its type
     * (site.nav.{type}), else the type's name (sections.types.{type}), else its key.
     */
    private function menuLabel(PageSection $section, SiteContext $site): string
    {
        $type = $this->registry->find($section->type);
        $title = $type instanceof SectionType ? ($this->contentFor($type, $section, $site)['title'] ?? null) : null;

        if (is_string($title) && trim($title) !== '') {
            return trim($title);
        }

        $locale = $site->locale->value;

        foreach (["site.nav.{$section->type}", "sections.types.{$section->type}"] as $key) {
            $label = Lang::has($key, $locale) ? Lang::get($key, [], $locale) : null;

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        return $section->type;
    }
}
