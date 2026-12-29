<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A library image for the editor's picker. Conversion URLs are given out once the
 * queued job has made them (P2-03); until then url and thumb_url point at the
 * owner-only websites.media.show, which shows the original to the signed-in owner
 * and later redirects to the conversion. The original never gets a public URL (ADR-008).
 *
 * @property Media $resource
 */
class WebsiteImageResource extends JsonResource
{
    /**
     * @return array{uuid: string, name: string, url: string, thumb_url: string, width: int, height: int, size: int, mime_type: string|null}
     */
    public function toArray(Request $request): array
    {
        $media = $this->resource;

        return [
            'uuid' => (string) $media->uuid,
            'name' => $media->name,
            'url' => $this->imageUrl($media, 'lg'),
            'thumb_url' => $this->imageUrl($media, 'thumb'),
            'width' => (int) $media->getCustomProperty('width'),
            'height' => (int) $media->getCustomProperty('height'),
            'size' => (int) $media->size,
            'mime_type' => $media->mime_type,
        ];
    }

    private function imageUrl(Media $media, string $conversion): string
    {
        if ($media->hasGeneratedConversion($conversion)) {
            return $media->getUrl($conversion);
        }

        return route('websites.media.show', [
            'website' => (string) $media->getAttribute('model_id'),
            'media' => (string) $media->uuid,
            'size' => $conversion,
        ]);
    }
}
