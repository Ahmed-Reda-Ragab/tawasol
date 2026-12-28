<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * A list of images from the website's media library. Each item has a shared
 * image and a caption and alt text per language; otherwise it behaves exactly
 * like a repeater.
 */
final readonly class GalleryField extends RepeaterField
{
    public const int TEXT_MAX_LENGTH = 160;

    public function __construct(string $key, string $label, bool $required = false, ?string $hint = null, int $maxItems = 24)
    {
        parent::__construct($key, $label, [
            new ImageField('image', 'sections.fields.image', required: true),
            new TextField('caption', 'sections.fields.caption', maxLength: self::TEXT_MAX_LENGTH),
            new TextField('alt', 'sections.fields.alt', maxLength: self::TEXT_MAX_LENGTH),
        ], $required, $hint, $maxItems);
    }

    public function type(): string
    {
        return 'gallery';
    }
}
