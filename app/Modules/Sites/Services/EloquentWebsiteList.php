<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\WebsiteList;
use App\Modules\Sites\DTOs\WebsiteCard;
use App\Modules\Sites\Models\Website;

/**
 * Reads through the workspace scope.
 */
final class EloquentWebsiteList implements WebsiteList
{
    public function all(): array
    {
        return Website::query()
            ->latest()
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Website $website): WebsiteCard => new WebsiteCard(
                id: $website->id,
                name: $website->name,
                statusLabel: $website->status->label(),
                statusColor: $website->status->color(),
                isLive: $website->isLive(),
                url: $website->isLive() ? SiteAddress::url($website->slug) : null,
            ))
            ->values()
            ->all();
    }
}
