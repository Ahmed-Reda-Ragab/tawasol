<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\CvToggleField;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\OffersCv;

/**
 * The opening section: name, headline, a button to the contact section and an
 * optional second button. Empty title and subtitle fall back to the live profile
 * name and headline. The image is shown by the split and cover layouts. A Download CV
 * button can join the buttons when the profile has a CV (OffersCv).
 */
final class HeroSection extends AbstractSectionType
{
    use OffersCv;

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
            new TextField('eyebrow', 'sections.fields.eyebrow', hint: 'sections.hints.eyebrow', maxLength: 60),
            new TextField('title', 'sections.fields.title', hint: 'sections.hints.hero_title', maxLength: 120),
            new TextField('subtitle', 'sections.fields.subtitle', hint: 'sections.hints.hero_subtitle', maxLength: 200),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new TextField('secondary_label', 'sections.fields.secondary_label', maxLength: 40),
            new UrlField('secondary_url', 'sections.fields.secondary_url', hint: 'sections.hints.link'),
            new CvToggleField,
            new ToggleField('show_photo', 'sections.fields.show_photo'),
            new ImageField('image', 'sections.fields.image', hint: 'sections.hints.hero_image'),
            new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
        ];
    }

    /**
     * @return array{cv: array{url: string, locale: Locale, fallback: bool}|null}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        return ['cv' => $this->cvButton($content, $site)];
    }

    public function variants(): array
    {
        return ['centered', 'split', 'cover'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'eyebrow' => __('sections.defaults.hero.eyebrow', [], $locale->value),
            'title' => '',
            'subtitle' => '',
            'button_label' => __('sections.defaults.hero.button_label', [], $locale->value),
            'secondary_label' => __('sections.defaults.hero.secondary_label', [], $locale->value),
            'secondary_url' => '#services',
            'show_cv' => false,
            'show_photo' => true,
            'image' => null,
            'image_alt' => '',
        ];
    }
}
