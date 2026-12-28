<?php

declare(strict_types=1);

namespace App\Modules\Sites\Sections\Concerns;

use App\Modules\Sites\DTOs\Fields\UrlField;
use App\Modules\Sites\DTOs\SiteImage;
use App\Modules\Sites\Services\ImageSet;

/**
 * Reads a section's stored repeater items for its views: only array items, plain
 * text, links that are still allowed, and library images looked up in the page's
 * ImageSet (answered from the renderer's preload, so no query per image).
 */
trait ReadsItems
{
    /**
     * The stored items that are arrays, in their order.
     *
     * @return list<array<array-key, mixed>>
     */
    protected function itemsOf(mixed $items): array
    {
        return is_array($items) ? array_values(array_filter($items, is_array(...))) : [];
    }

    /**
     * The trimmed text, or an empty string for anything that is not text.
     */
    protected function textOf(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * The library image with this uuid, or null when it is empty, gone or of another workspace.
     */
    protected function imageOf(mixed $uuid): ?SiteImage
    {
        return is_string($uuid) && $uuid !== '' ? app(ImageSet::class)->find($uuid) : null;
    }

    /**
     * The link when it still has an allowed form, checked again on output; otherwise null.
     */
    protected function urlOf(mixed $url): ?string
    {
        return is_string($url) && trim($url) !== '' && UrlField::isAllowed($url) ? trim($url) : null;
    }

    /**
     * Whether the link leaves the website (http or https), so it opens in a new tab.
     */
    protected function isExternal(?string $url): bool
    {
        return $url !== null && preg_match('/^https?:\/\//i', $url) === 1;
    }
}
