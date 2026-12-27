<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\Enums\SectionCategory;

/**
 * The footer: the social links from the live profile and a closing line.
 */
final class SocialSection extends AbstractSectionType
{
    public function key(): string
    {
        return 'social';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::ProfileBound;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextField('note', 'sections.fields.note', maxLength: 200),
        ];
    }

    public function variants(): array
    {
        return ['footer'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.social.title', [], $locale->value),
            'note' => '',
        ];
    }
}
