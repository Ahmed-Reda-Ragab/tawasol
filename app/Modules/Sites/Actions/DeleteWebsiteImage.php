<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Exceptions\ImageInUse;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Deletes a library image and its files, unless the website still shows it (P1-26):
 * in a section of the draft, in its SEO social image, or in the version that is online
 * (P1-09). Sections store images as uuids anywhere in their content (an image field, a
 * gallery item…), so the whole stored JSON is searched.
 *
 * A usage is ['section_id' => …, 'type' => …]: the section's id and type, or null and
 * "seo" for the social image. Usages in the published version also carry 'published' => true.
 */
final class DeleteWebsiteImage
{
    /**
     * @throws ImageInUse
     */
    public function handle(Website $website, Media $image): void
    {
        $uuid = (string) $image->uuid;
        $usages = [...$this->draftUsages($website, $uuid), ...$this->publishedUsages($website, $uuid)];

        if ($usages !== []) {
            throw ImageInUse::in($usages);
        }

        $image->delete();
    }

    /**
     * The draft sections whose content or settings mention the uuid, in page order, then the SEO settings.
     *
     * @return list<array{section_id: string|null, type: string}>
     */
    private function draftUsages(Website $website, string $uuid): array
    {
        $usages = PageSection::query()
            ->where('website_id', $website->id)
            ->orderBy('page_id')
            ->orderBy('sort_order')
            ->get(['id', 'type', 'content', 'settings'])
            ->filter(static fn (PageSection $section): bool => str_contains((string) json_encode([$section->content, $section->settings]), $uuid))
            ->map(static fn (PageSection $section): array => ['section_id' => $section->id, 'type' => $section->type])
            ->values()
            ->all();

        if (str_contains((string) json_encode($website->seo), $uuid)) {
            $usages[] = ['section_id' => null, 'type' => 'seo'];
        }

        return $usages;
    }

    /**
     * Where the version online shows the uuid, while the website is published (or
     * suspended, which can be lifted). Unpublishing drops the hold: the next publish
     * snapshots the draft again.
     *
     * @return list<array{section_id: string|null, type: string, published: true}>
     */
    private function publishedUsages(Website $website, string $uuid): array
    {
        if ($website->published_version_id === null || ! in_array($website->status, [WebsiteStatus::Published, WebsiteStatus::Suspended], true)) {
            return [];
        }

        $snapshot = WebsiteVersion::query()->whereKey($website->published_version_id)->value('snapshot');
        $snapshot = is_string($snapshot) ? json_decode($snapshot, true) : $snapshot;

        if (! is_array($snapshot) || ! in_array($uuid, (array) ($snapshot['images'] ?? []), true)) {
            return [];
        }

        $usages = [];

        foreach ((array) ($snapshot['pages'] ?? []) as $page) {
            foreach ((array) ($page['sections'] ?? []) as $section) {
                if (str_contains((string) json_encode([$section['content'] ?? null, $section['settings'] ?? null]), $uuid)) {
                    $usages[] = ['section_id' => (string) ($section['id'] ?? ''), 'type' => (string) ($section['type'] ?? ''), 'published' => true];
                }
            }
        }

        if (str_contains((string) json_encode($snapshot['seo'] ?? null), $uuid)) {
            $usages[] = ['section_id' => null, 'type' => 'seo', 'published' => true];
        }

        return $usages !== [] ? $usages : [['section_id' => null, 'type' => 'page', 'published' => true]];
    }
}
