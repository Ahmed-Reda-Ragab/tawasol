<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;

/**
 * Logos of clients and partners in a centred row or a grid (P1-35), grey until
 * hovered or focused. A logo can link to the company's website.
 *
 * A logo whose image is missing is left out of public pages and shown as an
 * upload placeholder in the preview.
 */
final class LogosSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MAX_ITEMS = 24;

    public function key(): string
    {
        return 'logos';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new RepeaterField('items', 'sections.fields.logos', [
                new ImageField('image', 'sections.fields.logo'),
                new TextField('name', 'sections.fields.company_name', maxLength: 80),
                new UrlField('url', 'sections.fields.website_link'),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['row', 'grid'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $names = __('sections.defaults.logos.names', [], $locale->value);

        return [
            'title' => __('sections.defaults.logos.title', [], $locale->value),
            'items' => array_map(static fn (string $name): array => [
                'image' => null,
                'name' => $name,
                'url' => null,
            ], is_array($names) ? array_values($names) : []),
        ];
    }

    /**
     * @return array{logos: list<array{uuid: string|null, name: string, url: string|null, external: bool}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $logos = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $image = $this->imageOf($item['image'] ?? null);

            if ($image === null && ! $site->preview) {
                continue;
            }

            $url = $this->urlOf($item['url'] ?? null);
            $logos[] = ['uuid' => $image?->uuid, 'name' => $this->textOf($item['name'] ?? null), 'url' => $url, 'external' => $this->isExternal($url)];
        }

        return ['logos' => $logos];
    }
}
