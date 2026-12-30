<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Models\User;
use App\Modules\Sites\DTOs\PublicationState;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;

/**
 * The publication state the dashboard shows (P1-09). The draft has unpublished changes
 * when its snapshot's fingerprint differs from the published version's, so any edit
 * counts (sections, style, theme, SEO) and undoing it clears the badge again.
 */
final class Publication
{
    public function __construct(
        private readonly SnapshotBuilder $snapshots,
        private readonly PublishChecks $checks,
    ) {}

    public function state(Website $website, ?User $publisher = null, bool $withChecks = true): PublicationState
    {
        $version = $website->publishedVersion;
        $isLive = $website->isLive() && $version !== null;

        return new PublicationState(
            status: $website->status ?? WebsiteStatus::Draft,
            isLive: $isLive,
            url: SiteAddress::url($website->slug),
            host: SiteAddress::display($website->slug),
            versionNumber: $version?->number,
            publishedAt: $version?->published_at,
            hasUnpublishedChanges: $isLive && $this->snapshots->hash($this->snapshots->build($website)) !== $version->content_hash,
            report: $withChecks ? $this->checks->run($website, $publisher) : null,
        );
    }
}
