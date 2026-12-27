<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\RichTextField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * A short introduction. An empty body shows the live profile bio instead (plan §5.3).
 */
final class AboutSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'about';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new RichTextField('body', 'sections.fields.body', hint: 'sections.hints.about_body'),
        ];
    }

    public function variants(): array
    {
        return ['text'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.about.title', [], $locale->value),
            'body' => '',
        ];
    }
}
