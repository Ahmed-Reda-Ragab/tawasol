<?php

declare(strict_types=1);

namespace App\Support\Media;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * What an <img> needs from an image's public webp conversions: src (the "md" one), every
 * conversion in srcset with its real width, the size of src, and the largest as full.
 * The image's own size was stored with it at upload (ImageSize).
 */
final readonly class ImageRenditions
{
    private function __construct(
        public string $src,
        public string $srcset,
        public int $width,
        public int $height,
        public string $full,
    ) {}

    /**
     * Null without an image, a known size or a finished conversion.
     *
     * @param  array<string, int>  $widths  conversion name => the width it fits within, smallest first
     */
    public static function of(?Media $media, array $widths): ?self
    {
        $width = (int) $media?->getCustomProperty('width');
        $height = (int) $media?->getCustomProperty('height');

        if ($media === null || $width < 1 || $height < 1) {
            return null;
        }

        /** @var array<string, array{url: string, width: int, height: int}> $renditions */
        $renditions = [];

        foreach ($widths as $conversion => $maxWidth) {
            if ($media->hasGeneratedConversion($conversion)) {
                $size = Fit::Max->calculateSize($width, $height, $maxWidth);
                $renditions[$conversion] = ['url' => $media->getUrl($conversion), 'width' => $size->width, 'height' => $size->height];
            }
        }

        if ($renditions === []) {
            return null;
        }

        $largest = end($renditions);
        $src = $renditions['md'] ?? $largest;
        $srcset = collect($renditions)
            ->unique('width')
            ->map(static fn (array $rendition): string => $rendition['url'].' '.$rendition['width'].'w')
            ->implode(', ');

        return new self($src['url'], $srcset, $src['width'], $src['height'], $largest['url']);
    }
}
