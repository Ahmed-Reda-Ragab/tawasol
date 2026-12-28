<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections;

use App\Enums\Locale;
use App\Modules\Sites\DTOs\Fields\GalleryField;
use App\Modules\Sites\DTOs\Fields\TextareaField;
use App\Modules\Sites\DTOs\Fields\TextField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\SiteImage;
use App\Modules\Sites\Enums\SectionCategory;
use App\Modules\Sites\Sections\Concerns\ReadsItems;

/**
 * Photos from the website's library as a grid, a masonry or a carousel; every
 * photo opens in a lightbox, or links to its full-size image without JS (P1-34).
 *
 * A photo whose image is gone is left out of public pages and shown as an upload
 * placeholder in the preview. A new gallery has no photos yet (each one needs an
 * image), so the preview shows a few placeholders where they will go.
 */
final class GallerySection extends AbstractSectionType
{
    use ReadsItems;

    public const int MAX_ITEMS = 24;

    public const int PREVIEW_PLACEHOLDERS = 3;

    public function key(): string
    {
        return 'gallery';
    }

    public function category(): SectionCategory
    {
        return SectionCategory::Content;
    }

    public function fields(): array
    {
        return [
            new TextField('title', 'sections.fields.title', maxLength: 80),
            new TextareaField('intro', 'sections.fields.intro', maxLength: 300, rows: 3),
            new GalleryField('items', 'sections.fields.photos', maxItems: self::MAX_ITEMS),
        ];
    }

    public function variants(): array
    {
        return ['grid', 'masonry', 'carousel'];
    }

    public function defaults(Locale $locale, string $presetKey): array
    {
        return [
            'title' => __('sections.defaults.gallery.title', [], $locale->value),
            'intro' => __('sections.defaults.gallery.intro', [], $locale->value),
            'items' => [],
        ];
    }

    /**
     * @return array{photos: list<array{uuid: string|null, image: SiteImage|null, caption: string, alt: string}>}
     */
    public function viewData(array $content, ?array $binding, SiteContext $site): array
    {
        $photos = [];

        foreach ($this->itemsOf($content['items'] ?? null) as $item) {
            $image = $this->imageOf($item['image'] ?? null);

            if ($image === null && ! $site->preview) {
                continue;
            }

            $photos[] = ['uuid' => $image?->uuid, 'image' => $image, 'caption' => $this->textOf($item['caption'] ?? null), 'alt' => $this->textOf($item['alt'] ?? null)];
        }

        if ($photos === [] && $site->preview) {
            $photos = array_fill(0, self::PREVIEW_PLACEHOLDERS, ['uuid' => null, 'image' => null, 'caption' => '', 'alt' => '']);
        }

        return ['photos' => $photos];
    }
}
