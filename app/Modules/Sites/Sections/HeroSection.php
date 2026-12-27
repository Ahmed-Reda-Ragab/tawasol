<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * The opening section: name, headline and a button to the contact section.
 * Empty title and subtitle fall back to the live profile name and headline.
 */
final class HeroSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'hero';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', hint: 'sections.hints.hero_title', maxLength: 120),
            new TextField('subtitle', 'sections.fields.subtitle', hint: 'sections.hints.hero_subtitle', maxLength: 200),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new ToggleField('show_photo', 'sections.fields.show_photo'),
        ];
    }

    public function variants(): array
    {
        return ['centered'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => '',
            'subtitle' => '',
            'button_label' => __('sections.defaults.hero.button_label', [], $locale->value),
            'show_photo' => true,
        ];
    }
}
