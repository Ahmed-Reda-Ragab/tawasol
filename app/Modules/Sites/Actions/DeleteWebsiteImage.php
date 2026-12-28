<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Exceptions\ImageInUse;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Deletes a library image and its files, unless a section of the website still
 * shows it (P1-26). Sections store images as uuids anywhere in their content
 * (an image field, a gallery item…), so the whole stored JSON is searched.
 */
final class DeleteWebsiteImage
{
    /**
     * @throws ImageInUse
     */
    public function handle(Website $website, Media $image): void
    {
        $usages = $this->usages($website, (string) $image->uuid);

        if ($usages !== []) {
            throw ImageInUse::in($usages);
        }

        $image->delete();
    }

    /**
     * The sections of the website whose content or settings mention the uuid, in page order.
     *
     * @return list<array{section_id: string, type: string}>
     */
    private function usages(Website $website, string $uuid): array
    {
        return PageSection::query()
            ->where('website_id', $website->id)
            ->orderBy('page_id')
            ->orderBy('sort_order')
            ->get(['id', 'type', 'content', 'settings'])
            ->filter(static fn (PageSection $section): bool => str_contains((string) json_encode([$section->content, $section->settings]), $uuid))
            ->map(static fn (PageSection $section): array => ['section_id' => $section->id, 'type' => $section->type])
            ->values()
            ->all();
    }
}
