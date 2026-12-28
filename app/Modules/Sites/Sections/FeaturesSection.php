<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\IconField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * Reasons to choose the owner: a few short points, each with an icon, a title and a line of text.
 */
final class FeaturesSection extends AbstractSectionType
{
    public const int MAX_ITEMS = 12;

    /**
     * The icon shown for an item without one, or with one the icon set no longer has.
     */
    public const string FALLBACK_ICON = 'check-circle';

    /**
     * The icons of the demo items, in order; their words are in sections.defaults.features.items.
     *
     * @var list<string>
     */
    private const array DEFAULT_ICONS = ['bolt', 'chat', 'shield'];

    public function key(): string
    {
        return 'features';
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
            new RepeaterField('items', 'sections.fields.features', [
                new IconField('icon', 'sections.fields.icon'),
                new TextField('title', 'sections.fields.title', required: true, maxLength: 80),
                new TextareaField('text', 'sections.fields.description', maxLength: 300, rows: 3),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['cards', 'icons'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.features.items', [], $locale->value);
        $items = is_array($items) ? array_values($items) : [];

        return [
            'title' => __('sections.defaults.features.title', [], $locale->value),
            'intro' => __('sections.defaults.features.intro', [], $locale->value),
            'items' => array_map(static fn (string $icon, int $position): array => [
                'icon' => $icon,
                'title' => $items[$position]['title'] ?? '',
                'text' => $items[$position]['text'] ?? '',
            ], self::DEFAULT_ICONS, array_keys(self::DEFAULT_ICONS)),
        ];
    }

    /**
     * The items with a title or text, each with an icon the icon set can draw.
     *
     * @return array{features: list<array{icon: string, title: string, text: string}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $features = [];

        foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = is_string($item['title'] ?? null) ? trim($item['title']) : '';
            $text = is_string($item['text'] ?? null) ? trim($item['text']) : '';
            $icon = $item['icon'] ?? null;

            if ($title === '' && $text === '') {
                continue;
            }

            $features[] = [
                'icon' => is_string($icon) && in_array($icon, IconField::ICONS, true) ? $icon : self::FALLBACK_ICON,
                'title' => $title,
                'text' => $text,
            ];
        }

        return ['features' => $features];
    }
}
