<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\CvToggleField;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\Fields\RichTextField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\OffersCv;

/**
 * A short introduction. An empty body shows the live profile bio instead (plan §5.3).
 * A checklist and a button may follow the text; the image layout puts an image beside it.
 * A Download CV button can follow too when the profile has a CV (OffersCv).
 */
final class AboutSection extends AbstractSectionType
{
    use OffersCv;

    public const int CHECKLIST_MAX_ITEMS = 8;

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
            new RepeaterField('checklist', 'sections.fields.checklist', [
                new TextField('text', 'sections.fields.point', required: true, maxLength: 120),
            ], hint: 'sections.hints.checklist', maxItems: self::CHECKLIST_MAX_ITEMS),
            new TextField('button_label', 'sections.fields.button_label', maxLength: 40),
            new UrlField('button_url', 'sections.fields.button_url', hint: 'sections.hints.link'),
            new CvToggleField,
            new ImageField('image', 'sections.fields.image', hint: 'sections.hints.about_image'),
            new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
        ];
    }

    public function variants(): array
    {
        return ['text', 'image'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        $points = __('sections.defaults.about.checklist', [], $locale->value);

        return [
            'title' => __('sections.defaults.about.title', [], $locale->value),
            'body' => '',
            'checklist' => array_map(
                static fn (string $point): array => ['text' => $point],
                is_array($points) ? array_values(array_filter($points, is_string(...))) : [],
            ),
            'button_label' => __('sections.defaults.about.button_label', [], $locale->value),
            'button_url' => '#contact',
            'show_cv' => false,
            'image' => null,
            'image_alt' => '',
        ];
    }

    /**
     * The checklist's filled points, as plain strings, and the Download CV button.
     *
     * @return array{checklist: list<string>, cv: array{url: string, locale: Locale, fallback: bool}|null}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $points = [];

        foreach (is_array($content['checklist'] ?? null) ? $content['checklist'] : [] as $item) {
            $text = is_array($item) ? ($item['text'] ?? null) : null;

            if (is_string($text) && trim($text) !== '') {
                $points[] = trim($text);
            }
        }

        return ['checklist' => $points, 'cv' => $this->cvButton($content, $site)];
    }
}
