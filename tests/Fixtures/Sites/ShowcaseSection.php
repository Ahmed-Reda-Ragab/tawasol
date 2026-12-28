<?php

declare(strict_types=1);

namespace Tests\Fixtures\Sites;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\GalleryField;
use App\Modules\Sites\DTOs\Fields\IconField;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\NumberField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\AbstractSectionType;

/**
 * A section type mixing translated and shared fields, for the tests of how
 * SectionForm keeps the languages of a section in step.
 */
final class ShowcaseSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'showcase';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', required: true),
            new UrlField('link', 'sections.fields.button_label', required: true),
            new NumberField('years', 'sections.fields.note', min: 0),
            new ImageField('photo', 'sections.fields.image'),
            new RepeaterField('faqs', 'sections.fields.body', [
                new TextField('question', 'sections.fields.title', required: true),
                new IconField('icon', 'sections.fields.subtitle'),
            ], maxItems: 3),
            new GalleryField('gallery', 'sections.fields.intro', maxItems: 3),
        ];
    }

    public function variants(): array
    {
        return ['grid'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return ['title' => $locale === Locale::Arabic ? 'أعمالي' : 'My work', 'link' => '#contact'];
    }
}
