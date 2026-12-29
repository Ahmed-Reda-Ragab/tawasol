<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Turns a website's draft into the snapshot a published version stores (plan §5.8, P1-09).
 * The public site renders only the snapshot, plus the live profile and catalog (D10).
 *
 * Format, snapshot_version 1:
 *
 *     snapshot_version  1; bump it and keep reading older ones when the format changes
 *     name              the website's name (the page title when there is no profile)
 *     template_key      the theme
 *     style             the owner's style overrides for that theme (Website::styleFor)
 *     default_locale    "ar" or "en"
 *     locales           the website's languages, the default first
 *     seo               websites.seo: index, title / description / image per locale
 *     settings          websites.settings
 *     pages             visible pages in order: id, key, slug, title, seo, sort_order and
 *                       sections, the visible ones in order: id, type, variant,
 *                       schema_version, content (per locale), binding, settings, sort_order
 *     images            every library image uuid the snapshot mentions, so none of them
 *                       can be deleted while the version is online
 *     form_schemas      the form sections' schemas by section id (FormSchemas::forPublishing,
 *                       FormSchema::toArray): the published page draws its forms from them
 *                       and the public intake endpoint validates against them (P1-11)
 */
final class SnapshotBuilder
{
    public const int VERSION = 1;

    public function __construct(private readonly FormSchemas $forms) {}

    /**
     * @return array{snapshot_version: int, name: string, template_key: string, style: array<string, mixed>, default_locale: string, locales: list<string>, seo: array<string, mixed>, settings: array<string, mixed>, pages: list<array<string, mixed>>, images: list<string>, form_schemas: array<string, mixed>}
     */
    public function build(Website $website): array
    {
        $languages = $website->languages();
        $locales = array_map(static fn (Locale $locale): string => $locale->value, $languages);

        $visiblePages = $website->pages()
            ->with('sections')
            ->where('is_visible', true)
            ->get();

        $pages = $visiblePages
            ->map(fn (WebsitePage $page): array => $this->page($page, $locales))
            ->values()
            ->all();

        $seo = $website->seo ?? [];

        return [
            'snapshot_version' => self::VERSION,
            'name' => $website->name,
            'template_key' => $website->template_key,
            'style' => $website->styleFor($website->template_key),
            'default_locale' => $website->default_locale->value,
            'locales' => $locales,
            'seo' => $seo,
            'settings' => $website->settings ?? [],
            'pages' => $pages,
            'images' => $this->imagesIn([$pages, $seo]),
            'form_schemas' => $this->forms->forPublishing($visiblePages->flatMap(static fn (WebsitePage $page): iterable => $page->sections), $languages),
        ];
    }

    /**
     * A fingerprint of the snapshot's content: equal for equal content, whatever the order
     * of keys in its maps. The dashboard compares the draft's with the published one's.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function hash(array $snapshot): string
    {
        return hash('sha256', (string) json_encode($this->canonical($snapshot), JSON_UNESCAPED_UNICODE));
    }

    /**
     * The image uuids anywhere in the given data, each once, in order of appearance.
     *
     * @param  array<array-key, mixed>  $data
     * @return list<string>
     */
    public function imagesIn(array $data): array
    {
        return array_values(array_unique(array_filter(
            Arr::flatten($data),
            static fn (mixed $value): bool => is_string($value) && Str::isUuid($value),
        )));
    }

    /**
     * @param  list<string>  $locales
     * @return array<string, mixed>
     */
    private function page(WebsitePage $page, array $locales): array
    {
        return [
            'id' => $page->id,
            'key' => $page->key,
            'slug' => $page->slug ?? [],
            'title' => $page->title ?? [],
            'seo' => $page->seo ?? [],
            'sort_order' => $page->sort_order,
            'sections' => $page->sections
                ->filter(static fn (PageSection $section): bool => $section->is_visible)
                ->map(static fn (PageSection $section): array => [
                    'id' => $section->id,
                    'type' => $section->type,
                    'variant' => $section->variant,
                    'schema_version' => $section->schema_version,
                    'content' => array_intersect_key($section->content ?? [], array_flip($locales)),
                    'binding' => $section->binding,
                    'settings' => $section->settings ?? [],
                    'sort_order' => $section->sort_order,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Maps sorted by key at every level; lists keep their order.
     */
    private function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map($this->canonical(...), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
