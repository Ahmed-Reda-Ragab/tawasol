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
use App\Modules\Sites\Sections\Concerns\ReadsItems;

/**
 * How working with the owner goes (P2-19): two to eight steps, each with an icon, a title
 * and a line of text. "steps" numbers them along a connecting line; "cards" sets them as cards.
 */
final class ProcessSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MIN_STEPS = 2;

    public const int MAX_STEPS = 8;

    /**
     * The icon shown for a step without one, or with one the icon set no longer has.
     */
    public const string FALLBACK_ICON = 'check-circle';

    /**
     * The icons of the demo steps, in order; their words are in sections.defaults.process.items.
     *
     * @var list<string>
     */
    private const array DEFAULT_ICONS = ['chat', 'light-bulb', 'cog', 'check-circle'];

    public function key(): string
    {
        return 'process';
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
            new RepeaterField('items', 'sections.fields.steps', [
                new IconField('icon', 'sections.fields.icon'),
                new TextField('title', 'sections.fields.title', required: true, maxLength: 80),
                new TextareaField('text', 'sections.fields.description', maxLength: 300, rows: 3),
            ], required: true, hint: 'sections.hints.steps', maxItems: self::MAX_STEPS, minItems: self::MIN_STEPS),
        ];
    }

    public function variants(): array
    {
        return ['steps', 'cards'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.process.items', [], $locale->value);
        $items = is_array($items) ? array_values($items) : [];

        return [
            'title' => __('sections.defaults.process.title', [], $locale->value),
            'intro' => __('sections.defaults.process.intro', [], $locale->value),
            'items' => array_map(static fn (string $icon, int $position): array => [
                'icon' => $icon,
                'title' => $items[$position]['title'] ?? '',
                'text' => $items[$position]['text'] ?? '',
            ], self::DEFAULT_ICONS, array_keys(self::DEFAULT_ICONS)),
        ];
    }

    /**
     * The steps with a title, at most MAX_STEPS, each with an icon the icon set can draw.
     *
     * @return array{steps: list<array{icon: string, title: string, text: string}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $steps = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $title = $this->textOf($item['title'] ?? null);
            $icon = $item['icon'] ?? null;

            if ($title === '') {
                continue;
            }

            $steps[] = [
                'icon' => is_string($icon) && in_array($icon, IconField::ICONS, true) ? $icon : self::FALLBACK_ICON,
                'title' => $title,
                'text' => $this->textOf($item['text'] ?? null),
            ];
        }

        return ['steps' => array_slice($steps, 0, self::MAX_STEPS)];
    }
}
