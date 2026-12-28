<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * A call to action: a short title and text with one button, and an optional image.
 */
final class CtaSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'cta';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 120),
            new TextareaField('text', 'sections.fields.body', maxLength: 300, rows: 3),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new UrlField('button_url', 'sections.fields.button_url', hint: 'sections.hints.link'),
            new ImageField('image', 'sections.fields.image', hint: 'sections.hints.optional_image'),
            new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
        ];
    }

    public function variants(): array
    {
        return ['band', 'boxed'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.cta.title', [], $locale->value),
            'text' => __('sections.defaults.cta.text', [], $locale->value),
            'button_label' => __('sections.defaults.cta.button_label', [], $locale->value),
            'button_url' => '#contact',
            'image' => null,
            'image_alt' => '',
        ];
    }
}
