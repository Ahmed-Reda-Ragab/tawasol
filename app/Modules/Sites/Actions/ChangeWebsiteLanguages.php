<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\Fields\Field;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Preset;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SeoDefaults;
use Illuminate\Support\Facades\DB;

/**
 * Switches a website between Arabic only, English only and both, and picks its default
 * language (P2-09). Saved to the draft; visitors see it with the next publish.
 *
 * Nothing is ever deleted: a language that is turned off keeps its content in every
 * section, its page titles and its SEO settings, so turning it on again brings them back.
 *
 * A language that is turned on is made whole, so no section renders blank in it:
 *
 * - every section is aligned again from the language that was the default until now, which
 *   holds the current shared values (images, links, numbers) and the current list items;
 * - an empty text takes the section's starting copy in that language (the preset's demo copy,
 *   else the type's defaults);
 * - a list item that is still the starting one in the old default takes its starting copy too.
 *   A list item the owner wrote stays empty in the new language: the editor flags it and the
 *   pre-publish check names it, because a translation cannot be guessed;
 * - every page gets a title, and the SEO settings get their defaults (SeoDefaults::backfill).
 *
 * Records website_languages_changed.
 */
final class ChangeWebsiteLanguages
{
    public function __construct(
        private readonly SectionRegistry $sections,
        private readonly SectionForm $form,
        private readonly PresetRegistry $presets,
        private readonly SeoDefaults $seo,
        private readonly ProductEvents $events,
    ) {}

    /**
     * @param  list<Locale>  $locales  the website's languages from now on, its default first
     */
    public function handle(Website $website, array $locales): void
    {
        $before = $website->languages();

        if ($locales === [] || $locales === $before) {
            return;
        }

        $added = array_values(array_filter($locales, static fn (Locale $locale): bool => ! in_array($locale, $before, true)));

        DB::transaction(function () use ($website, $locales, $before, $added): void {
            $website->update([
                'default_locale' => $locales[0],
                'locales' => array_map(static fn (Locale $locale): string => $locale->value, $locales),
            ]);

            if ($added === []) {
                return;
            }

            $preset = $this->presets->find($website->preset_key);
            $alignOrder = [$before[0], ...array_values(array_filter($locales, static fn (Locale $locale): bool => $locale !== $before[0]))];

            foreach ($website->sections()->get() as $section) {
                $this->completeSection($website, $section, $alignOrder, $added, $preset);
            }

            foreach ($website->pages()->get() as $page) {
                $this->titlePage($page, $added, $before[0]);
            }
        });

        $this->seo->backfill($website);

        $this->events->record(ProductEvents::WEBSITE_LANGUAGES_CHANGED, [
            'website_id' => $website->id,
            'locales' => implode(',', array_map(static fn (Locale $locale): string => $locale->value, $locales)),
            'default_locale' => $locales[0]->value,
            'added' => implode(',', array_map(static fn (Locale $locale): string => $locale->value, $added)),
        ]);
    }

    /**
     * @param  list<Locale>  $alignOrder  the old default first (the source of shared values), then the new languages
     * @param  list<Locale>  $added
     */
    private function completeSection(Website $website, PageSection $section, array $alignOrder, array $added, ?Preset $preset): void
    {
        $type = $this->sections->find($section->type);

        if (! $type instanceof SectionType || $section->schema_version > $type->schemaVersion()) {
            return;
        }

        $content = [];

        foreach ($section->content as $code => $values) {
            $content[$code] = $section->schema_version < $type->schemaVersion() ? $type->upgrade($values, $section->schema_version) : $values;
        }

        $source = $alignOrder[0]->value;
        $sourceDemo = $type->sanitize($this->startingCopy($type, $alignOrder[0], $website, $preset));
        $demos = [];

        foreach ($added as $locale) {
            $demos[$locale->value] = $type->sanitize($this->startingCopy($type, $locale, $website, $preset));
            $content[$locale->value] = $this->fillTexts($type, $content[$locale->value] ?? [], $demos[$locale->value]);
        }

        $aligned = $this->form->sanitize($type, $content, $alignOrder);

        foreach ($added as $locale) {
            $aligned[$locale->value] = $this->fillItems($type, $aligned[$locale->value], $aligned[$source] ?? [], $sourceDemo, $demos[$locale->value]);
        }

        $section->content = [...array_diff_key($content, $aligned), ...$aligned];
        $section->schema_version = $type->schemaVersion();
        $section->save();
    }

    /**
     * A new section's content in one language: the preset's demo copy over the type's defaults.
     *
     * @return array<string, mixed>
     */
    private function startingCopy(SectionType $type, Locale $locale, Website $website, ?Preset $preset): array
    {
        return $preset !== null ? $preset->content($type, $locale) : $type->defaults($locale, $website->preset_key);
    }

    /**
     * Every translated text (outside lists) that is empty here takes the starting copy.
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $demo
     * @return array<string, mixed>
     */
    private function fillTexts(SectionType $type, array $values, array $demo): array
    {
        foreach ($type->fields() as $field) {
            if ($field instanceof RepeaterField || ! $field->translatable()) {
                continue;
            }

            if (self::isBlank($values[$field->key] ?? null) && ! self::isBlank($demo[$field->key] ?? null)) {
                $values[$field->key] = $demo[$field->key];
            }
        }

        return $values;
    }

    /**
     * A list item with no text here, which in the old default is still the starting item at
     * the same place, takes that place's starting copy in this language.
     *
     * @param  array<string, mixed>  $values  this language, aligned
     * @param  array<string, mixed>  $source  the old default, aligned
     * @param  array<string, mixed>  $sourceDemo  the starting copy in the old default
     * @param  array<string, mixed>  $demo  the starting copy in this language
     * @return array<string, mixed>
     */
    private function fillItems(SectionType $type, array $values, array $source, array $sourceDemo, array $demo): array
    {
        foreach ($type->fields() as $field) {
            if (! $field instanceof RepeaterField || ! is_array($values[$field->key] ?? null)) {
                continue;
            }

            $translated = array_values(array_filter($field->fields, static fn (Field $itemField): bool => $itemField->translatable()));

            foreach ($values[$field->key] as $position => $item) {
                $sourceItem = $source[$field->key][$position] ?? null;
                $sourceDemoItem = $sourceDemo[$field->key][$position] ?? null;
                $demoItem = $demo[$field->key][$position] ?? null;

                if (! is_array($item) || ! is_array($sourceItem) || ! is_array($sourceDemoItem) || ! is_array($demoItem)) {
                    continue;
                }

                if (! $this->isEmptyItem($translated, $item) || ! $this->isSameItem($translated, $sourceItem, $sourceDemoItem)) {
                    continue;
                }

                foreach ($translated as $itemField) {
                    $values[$field->key][$position][$itemField->key] = $demoItem[$itemField->key] ?? $item[$itemField->key] ?? null;
                }
            }
        }

        return $values;
    }

    /**
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $item
     */
    private function isEmptyItem(array $fields, array $item): bool
    {
        foreach ($fields as $field) {
            if (! self::isBlank($item[$field->key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<Field>  $fields
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $other
     */
    private function isSameItem(array $fields, array $item, array $other): bool
    {
        foreach ($fields as $field) {
            if (self::text($item[$field->key] ?? null) !== self::text($other[$field->key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<Locale>  $added
     */
    private function titlePage(WebsitePage $page, array $added, Locale $source): void
    {
        $titles = is_array($page->title) ? $page->title : [];

        foreach ($added as $locale) {
            if (self::isBlank($titles[$locale->value] ?? null)) {
                $titles[$locale->value] = $page->key === WebsitePage::HOME
                    ? __('websites.pages.home', [], $locale->value)
                    : (string) ($titles[$source->value] ?? '');
            }
        }

        if ($titles !== $page->title) {
            $page->update(['title' => $titles]);
        }
    }

    private static function isBlank(mixed $value): bool
    {
        return $value === null || $value === [] || (is_scalar($value) && self::text($value) === '');
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
    }
}
