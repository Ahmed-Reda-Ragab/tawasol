<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;
use Illuminate\Support\Str;

/**
 * What clients say, as cards or a carousel (P1-35). A testimonial without a quote
 * is left out; one without a photo shows the first letter of the name instead.
 */
final class TestimonialsSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MAX_ITEMS = 12;

    public function key(): string
    {
        return 'testimonials';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new RepeaterField('items', 'sections.fields.testimonials', [
                new TextareaField('quote', 'sections.fields.quote', maxLength: 600, rows: 4),
                new TextField('name', 'sections.fields.person_name', maxLength: 80),
                new TextField('role', 'sections.fields.person_role', maxLength: 80),
                new ImageField('photo', 'sections.fields.photo'),
                new TextField('photo_alt', 'sections.fields.alt', maxLength: 160),
            ], maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['cards', 'carousel'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $items = __('sections.defaults.testimonials.items', [], $locale->value);

        return [
            'title' => __('sections.defaults.testimonials.title', [], $locale->value),
            'items' => array_map(static fn (array $item): array => [
                'quote' => $item['quote'],
                'name' => $item['name'],
                'role' => $item['role'],
                'photo' => null,
                'photo_alt' => '',
            ], is_array($items) ? $items : []),
        ];
    }

    /**
     * @return array{testimonials: list<array{quote: string, name: string, role: string, initial: string, photo: string|null, photo_alt: string}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $testimonials = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $quote = $this->textOf($item['quote'] ?? null);

            if ($quote === '') {
                continue;
            }

            $name = $this->textOf($item['name'] ?? null);

            $testimonials[] = [
                'quote' => $quote,
                'name' => $name,
                'role' => $this->textOf($item['role'] ?? null),
                'initial' => Str::upper(mb_substr($name, 0, 1)),
                'photo' => $this->imageOf($item['photo'] ?? null)?->uuid,
                'photo_alt' => $this->textOf($item['photo_alt'] ?? null),
            ];
        }

        return ['testimonials' => $testimonials];
    }
}
