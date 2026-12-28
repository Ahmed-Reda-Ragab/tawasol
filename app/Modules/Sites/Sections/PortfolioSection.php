<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\SiteImage;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;

/**
 * Selected projects as cards or alternating rows (P1-34). The cards can be
 * filtered by category when the projects use two or more.
 *
 * A project without an image still shows its text on public pages; one with
 * neither image nor words is left out. The preview shows an upload placeholder
 * where an image is missing.
 */
final class PortfolioSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MAX_ITEMS = 12;

    public function key(): string
    {
        return 'portfolio';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new RepeaterField('items', 'sections.fields.projects', [
                new ImageField('image', 'sections.fields.image'),
                new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
                new TextField('title', 'sections.fields.project_title', maxLength: 80),
                new TextField('category', 'sections.fields.category', maxLength: 40),
                new TextareaField('text', 'sections.fields.project_text', maxLength: 300, rows: 3),
                new UrlField('url', 'sections.fields.link'),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['grid', 'list'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.portfolio.items', [], $locale->value);

        return [
            'title' => __('sections.defaults.portfolio.title', [], $locale->value),
            'intro' => __('sections.defaults.portfolio.intro', [], $locale->value),
            'items' => array_map(static fn (array $item): array => [
                'image' => null,
                'image_alt' => '',
                'title' => $item['title'],
                'category' => $item['category'],
                'text' => $item['text'],
                'url' => null,
            ], is_array($items) ? $items : []),
        ];
    }

    /**
     * @return array{projects: list<array{uuid: string|null, image: SiteImage|null, alt: string, title: string, category: string, text: string, url: string|null, external: bool}>, categories: list<string>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $projects = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $image = $this->imageOf($item['image'] ?? null);
            $url = $this->urlOf($item['url'] ?? null);
            $project = [
                'uuid' => $image?->uuid,
                'image' => $image,
                'alt' => $this->textOf($item['image_alt'] ?? null),
                'title' => $this->textOf($item['title'] ?? null),
                'category' => $this->textOf($item['category'] ?? null),
                'text' => $this->textOf($item['text'] ?? null),
                'url' => $url,
                'external' => $this->isExternal($url),
            ];

            if ($site->preview || $image !== null || $project['title'] !== '' || $project['text'] !== '') {
                $projects[] = $project;
            }
        }

        $categories = array_values(array_unique(array_filter(array_column($projects, 'category'), static fn (string $category): bool => $category !== '')));

        return ['projects' => $projects, 'categories' => $categories];
    }
}
