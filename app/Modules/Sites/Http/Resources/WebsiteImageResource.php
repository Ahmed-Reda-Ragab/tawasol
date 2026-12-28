<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A library image for the editor's picker. Only conversion URLs are given out:
 * the original stays on the private disk (ADR-008).
 *
 * @property Media $resource
 */
class WebsiteImageResource extends JsonResource
{
    /**
     * @return array{uuid: string, name: string, url: string|null, thumb_url: string|null, width: int, height: int, size: int, mime_type: string|null}
     */
    public function toArray(Request $request): array
    {
        $media = $this->resource;

        return [
            'uuid' => (string) $media->uuid,
            'name' => $media->name,
            'url' => $this->conversionUrl($media, 'lg'),
            'thumb_url' => $this->conversionUrl($media, 'thumb'),
            'width' => (int) $media->getCustomProperty('width'),
            'height' => (int) $media->getCustomProperty('height'),
            'size' => (int) $media->size,
            'mime_type' => $media->mime_type,
        ];
    }

    private function conversionUrl(Media $media, string $conversion): ?string
    {
        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : null;
    }
}
