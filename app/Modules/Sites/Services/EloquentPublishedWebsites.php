<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Contracts\PublishedWebsites;
use App\Modules\Sites\DTOs\PublishedWebsite;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;

/**
 * Reads and unpublishes through the workspace scope.
 */
final class EloquentPublishedWebsites implements PublishedWebsites
{
    public function __construct(
        private readonly UnpublishWebsite $unpublish,
    ) {}

    public function live(): array
    {
        return Website::query()
            ->where('status', WebsiteStatus::Published)
            ->whereNotNull('published_version_id')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Website $website): PublishedWebsite => new PublishedWebsite(
                id: $website->id,
                name: $website->name,
                host: SiteAddress::display($website->slug),
                url: SiteAddress::url($website->slug),
                publishedAt: $website->published_at?->toImmutable(),
            ))
            ->values()
            ->all();
    }

    public function workspaceIds(): array
    {
        return array_values(Website::withoutWorkspaceScope()
            ->where('status', WebsiteStatus::Published)
            ->whereNotNull('published_version_id')
            ->distinct()
            ->orderBy('workspace_id')
            ->pluck('workspace_id')
            ->all());
    }

    public function unpublish(array $ids): int
    {
        if ($ids === []) {
            return 0;
        }

        $count = 0;

        foreach (Website::query()->whereIn('id', $ids)->get() as $website) {
            if ($website->isLive()) {
                $this->unpublish->handle($website);
                $count++;
            }
        }

        return $count;
    }
}
