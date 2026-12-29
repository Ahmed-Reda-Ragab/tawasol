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
 *
 * Conversions are made by a queued job (P2-03). Until it has run, an image is
 * pending: a public page leaves it out, and the owner's preview (previewing(true),
 * set by SectionRenderer) shows the original through the owner-only route
 * websites.media.show. A page that met a pending image says so (hasPending()), so
 * PublicSitePage does not cache it without the image.
 */
final class ImageSet
{
    /** @var array<string, Media|null> uuid => library image; null once looked up and not found */
    private array $media = [];

    private bool $preview = false;

    private bool $pending = false;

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
            if (is_string($uuid) && Str::isUuid($uuid) && ! array_key_exists($uuid, $this->media)) {
                $wanted[$uuid] = null;
            }
        }

        if ($wanted === []) {
            return;
        }

        $this->media += $wanted;
        $website = new Website;

        /** @var class-string<Media> $mediaModel */
        $mediaModel = $website->getMediaModel();

        $found = $mediaModel::query()
            ->where('model_type', $website->getMorphClass())
            ->where('collection_name', Website::LIBRARY)
            ->whereIn('uuid', array_keys($wanted))
            ->get();

        foreach ($found as $media) {
            $this->media[(string) $media->uuid] = $media;
        }
    }

    /**
     * Whether the page being rendered is the owner's preview, where a pending image
     * shows its original instead of nothing.
     */
    public function previewing(bool $preview): void
    {
        $this->preview = $preview;
    }

    public function find(string $uuid): ?SiteImage
    {
        $this->preload([$uuid]);
        $media = $this->media[$uuid] ?? null;

        if ($media === null) {
            return null;
        }

        $image = $this->siteImage($media);

        if ($image !== null || ! $this->isPending($media)) {
            return $image;
        }

        $this->pending = true;

        return $this->preview ? $this->pendingImage($media) : null;
    }

    /**
     * The png conversions of the image chosen as the site icon (Website::FAVICON_SIZES) that
     * exist, by conversion name; none for an image that is not marked as the icon. One still
     * waiting for its queued job counts as pending, so the page is not cached without it.
     *
     * @return array<string, string> conversion name => url
     */
    public function favicon(string $uuid): array
    {
        $this->preload([$uuid]);
        $media = $this->media[$uuid] ?? null;

        if ($media === null || $media->getCustomProperty(Website::FAVICON) !== true) {
            return [];
        }

        $urls = [];

        foreach (array_keys(Website::FAVICON_SIZES) as $conversion) {
            if ($media->hasGeneratedConversion($conversion)) {
                $urls[$conversion] = $media->getUrl($conversion);
            } else {
                $this->pending = true;
            }
        }

        return $urls;
    }

    /**
     * Whether an image looked up since the set was made is still waiting for its conversions.
     */
    public function hasPending(): bool
    {
        return $this->pending;
    }

    /**
     * Null when no conversion exists or the original size was never recorded.
     */
    private function siteImage(Media $media): ?SiteImage
    {
        [$width, $height] = $this->originalSize($media);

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

    /**
     * A recorded size and no conversion made yet: the queued job has not run (or failed,
     * and media:regenerate-missing will queue it again).
     */
    private function isPending(Media $media): bool
    {
        [$width, $height] = $this->originalSize($media);

        if ($width < 1 || $height < 1) {
            return false;
        }

        foreach (array_keys(Website::IMAGE_WIDTHS) as $conversion) {
            if ($media->hasGeneratedConversion($conversion)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The original through the owner-only route, sized as the 960 px conversion will be,
     * so the preview's layout does not move when the conversions arrive.
     */
    private function pendingImage(Media $media): SiteImage
    {
        [$width, $height] = $this->originalSize($media);
        $size = Fit::Max->calculateSize($width, $height, Website::IMAGE_WIDTHS['md']);
        $url = static fn (string $conversion): string => route('websites.media.show', [
            'website' => (string) $media->getAttribute('model_id'),
            'media' => (string) $media->uuid,
            'size' => $conversion,
        ]);

        return new SiteImage((string) $media->uuid, $url('md'), '', $size->width, $size->height, $url('lg'));
    }

    /**
     * @return array{int, int}
     */
    private function originalSize(Media $media): array
    {
        return [(int) $media->getCustomProperty('width'), (int) $media->getCustomProperty('height')];
    }
}
