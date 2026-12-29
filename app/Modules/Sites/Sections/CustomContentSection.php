<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\ImageField;
use App\Modules\Sites\DTOs\Fields\RichTextField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;
use Stevebauman\Purify\Facades\Purify;

/**
 * Free text the owner writes (P2-05): an optional title and formatted text, limited to the
 * purify allowlist (headings, lists, links, bold and italic, quotes) when saved and again
 * when shown, and an optional image. "prose" is one readable column with the image above
 * the text; "two_columns" puts the image beside the text, or without one the title beside it.
 */
final class CustomContentSection extends AbstractSectionType
{
    use ReadsItems;

    public function key(): string
    {
        return 'custom_content';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new RichTextField('body', 'sections.fields.body', maxLength: 10000),
            new ImageField('image', 'sections.fields.image', hint: 'sections.hints.custom_content_image'),
            new TextField('image_alt', 'sections.fields.alt', maxLength: 160),
        ];
    }

    public function variants(): array
    {
        return ['prose', 'two_columns'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.custom_content.title', [], $locale->value),
            'body' => __('sections.defaults.custom_content.body', [], $locale->value),
            'image' => null,
            'image_alt' => '',
        ];
    }

    /**
     * The text purified again (empty when nothing readable is left), and whether the section
     * has anything to show.
     *
     * @return array{body: string, hasImage: bool, isEmpty: bool}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $body = is_string($content['body'] ?? null) ? Purify::clean($content['body']) : '';
        $body = trim(strip_tags($body)) === '' ? '' : $body;
        $hasImage = $this->imageOf($content['image'] ?? null) !== null;

        return [
            'body' => $body,
            'hasImage' => $hasImage,
            'isEmpty' => $body === '' && $this->textOf($content['title'] ?? null) === '' && ! $hasImage,
        ];
    }
}
