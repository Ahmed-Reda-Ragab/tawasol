<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\SiteImage;
use App\Modules\Sites\Models\Website;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The library images of the page being rendered (P1-27), registered as a scoped
 * instance so it never outlives one request or job.
 *
 * The renderer preloads every uuid on a page in one query; `<x-sites.image>` then
 * finds each image without a query. An image that was not preloaded costs one
 * query of its own. Images are read through the workspace-scoped media model, so
 * another workspace's uuid never resolves. Only conversion URLs are given out:
 * originals stay private (ADR-008).
 */
final class ImageSet
{
    /** @var array<string, SiteImage|null> uuid => image; null once looked up and not found */
    private array $images = [];

    /**
     * Loads the images in one query. Nested arrays are walked and values that are not
     * uuids are ignored, so a page's whole section content can be passed as it is.
     *
     * @param  array<array-key, mixed>  $uuids
     */
    public function preload(array $uuids): void
    {
        $wanted = [];

        foreach (Arr::flatten($uuids) as $uuid) {
            if (is_string($uuid) && Str::isUuid($uuid) && ! array_key_exists($uuid, $this->images)) {
                $wanted[$uuid] = null;
            }
        }

        if ($wanted === []) {
            return;
        }

        $this->images += $wanted;
        $website = new Website;

        /** @var class-string<Media> $mediaModel */
        $mediaModel = $website->getMediaModel();

        $found = $mediaModel::query()
            ->where('model_type', $website->getMorphClass())
            ->where('collection_name', Website::LIBRARY)
            ->whereIn('uuid', array_keys($wanted))
            ->get();

        foreach ($found as $media) {
            $this->images[(string) $media->uuid] = $this->siteImage($media);
        }
    }

    public function find(string $uuid): ?SiteImage
    {
        $this->preload([$uuid]);

        return $this->images[$uuid] ?? null;
    }

    /**
     * Null when no conversion exists or the original size was never recorded.
     */
    private function siteImage(Media $media): ?SiteImage
    {
        $width = (int) $media->getCustomProperty('width');
        $height = (int) $media->getCustomProperty('height');

        if ($width < 1 || $height < 1) {
            return null;
        }

        /** @var array<string, array{url: string, width: int, height: int}> $renditions */
        $renditions = [];

        foreach (Website::IMAGE_WIDTHS as $conversion => $maxWidth) {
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

        return new SiteImage((string) $media->uuid, $src['url'], $srcset, $src['width'], $src['height'], $largest['url']);
    }
}
