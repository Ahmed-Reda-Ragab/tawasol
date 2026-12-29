<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\ToggleField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;

/**
 * An opening section of two to five slides (P2-19), each with an image, a small line, a
 * title, a subtitle and a button. "fade" cross-fades the slides in place; "slide" moves them
 * along a scroll-snap strip that visitors can also swipe. Both are drawn by siteSlider
 * (resources/js/site/slider.js): arrows and dots, the arrow keys, and autoplay only when
 * the owner turns it on, paused on hover and focus and never under reduced motion.
 *
 * A slide without a title is left out. A slide without an image keeps its text on the
 * theme's solid colour; the preview also shows where to upload one.
 */
final class HeroSliderSection extends AbstractSectionType
{
    use ReadsItems;

    public const int MIN_SLIDES = 2;

    public const int MAX_SLIDES = 5;

    /**
     * Seconds each slide stays when autoplay is on.
     */
    public const int INTERVAL_SECONDS = 6;

    /**
     * Where the demo slides' buttons lead, in order; their words are in sections.defaults.hero_slider.slides.
     *
     * @var list<string>
     */
    private const array DEFAULT_LINKS = ['#contact', '#services', '#contact'];

    public function key(): string
    {
        return 'hero_slider';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new ToggleField('autoplay', 'sections.fields.autoplay', hint: 'sections.hints.autoplay'),
            new RepeaterField('slides', 'sections.fields.slides', [
                new ImageField('image', 'sections.fields.image'),
                new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
                new TextField('eyebrow', 'sections.fields.eyebrow', maxLength: 60),
                new TextField('title', 'sections.fields.title', required: true, maxLength: 120),
                new TextField('subtitle', 'sections.fields.subtitle', maxLength: 200),
                new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
                new UrlField('button_url', 'sections.fields.button_url', hint: 'sections.hints.link'),
            ], required: true, hint: 'sections.hints.slides', maxItems: self::MAX_SLIDES, minItems: self::MIN_SLIDES),
        ];
    }

    public function variants(): array
    {
        return ['fade', 'slide'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $slides = __('sections.defaults.hero_slider.slides', [], $locale->value);
        $slides = is_array($slides) ? array_values($slides) : [];

        return [
            'autoplay' => false,
            'slides' => array_map(static fn (array $slide, int $position): array => [
                'image' => null,
                'image_alt' => '',
                'eyebrow' => $slide['eyebrow'],
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'button_label' => $slide['button_label'],
                'button_url' => self::DEFAULT_LINKS[$position] ?? '#contact',
            ], $slides, array_keys($slides)),
        ];
    }

    /**
     * The slides with a title, at most MAX_SLIDES, each with its image (null when it has none
     * or it is gone) and its button only when it has a label and an allowed link.
     *
     * @return array{slides: list<array{image: string|null, alt: string, eyebrow: string, title: string, subtitle: string, button_label: string, button_url: string|null}>, autoplay: bool, interval: int}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $slides = [];

        foreach ($this->itemsOf($content['slides'] ?? null) as $slide) {
            $title = $this->textOf($slide['title'] ?? null);

            if ($title === '') {
                continue;
            }

            $label = $this->textOf($slide['button_label'] ?? null);
            $url = $this->urlOf($slide['button_url'] ?? null);

            $slides[] = [
                'image' => $this->imageOf($slide['image'] ?? null)?->uuid,
                'alt' => $this->textOf($slide['image_alt'] ?? null),
                'eyebrow' => $this->textOf($slide['eyebrow'] ?? null),
                'title' => $title,
                'subtitle' => $this->textOf($slide['subtitle'] ?? null),
                'button_label' => $label,
                'button_url' => $label !== '' ? $url : null,
            ];
        }

        return [
            'slides' => array_slice($slides, 0, self::MAX_SLIDES),
            'autoplay' => filter_var($content['autoplay'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'interval' => self::INTERVAL_SECONDS,
        ];
    }
}
