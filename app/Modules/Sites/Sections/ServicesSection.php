<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Catalog\Contracts\ServiceCatalog;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * The owner's active services, read live from the catalog. The binding can pick
 * services by id and limit how many are shown. Shown as cards, or as a compact
 * list with an icon per service.
 */
final class ServicesSection extends AbstractSectionType
{
    public const int DEFAULT_LIMIT = 6;

    public function __construct(private readonly ServiceCatalog $catalog) {}

    public function key(): string
    {
        return 'services';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::CatalogBound;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new ToggleField('show_prices', 'sections.fields.show_prices'),
        ];
    }

    public function variants(): array
    {
        return ['cards', 'icons'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.services.title', [], $locale->value),
            'intro' => '',
            'show_prices' => true,
        ];
    }

    public function defaultBinding(): array
    {
        return ['source' => 'catalog.services', 'ids' => null, 'limit' => self::DEFAULT_LIMIT];
    }

    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $ids = $binding['ids'] ?? null;
        $limit = $binding['limit'] ?? self::DEFAULT_LIMIT;

        return [
            'services' => $this->catalog->active(
                $site->locale,
                is_array($ids) ? array_values(array_filter($ids, is_string(...))) : null,
                is_int($limit) && $limit > 0 ? $limit : self::DEFAULT_LIMIT,
            ),
        ];
    }
}
