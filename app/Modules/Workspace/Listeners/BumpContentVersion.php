<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Listeners;

use App\Modules\Billing\Events\WorkspacePlanChanged;
use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Reviews\Events\PublishedReviewsChanged;
use App\Modules\Workspace\Models\Workspace;

/**
 * Counts up workspaces.content_version whenever content that published websites
 * show live changes (profile, services catalog, client reviews), or what their plan lets them show
 * (the "Made with Tawasol" badge, P4-04). Public page caches are
 * keyed by it, so they refresh without manual purges (plan §5.9).
 */
final class BumpContentVersion
{
    public function handleProfileUpdated(ProfileUpdated $event): void
    {
        $this->bump($event->workspaceId);
    }

    public function handleServiceCatalogChanged(ServiceCatalogChanged $event): void
    {
        $this->bump($event->workspaceId);
    }

    public function handleWorkspacePlanChanged(WorkspacePlanChanged $event): void
    {
        $this->bump($event->workspaceId);
    }

    public function handlePublishedReviewsChanged(PublishedReviewsChanged $event): void
    {
        $this->bump($event->workspaceId);
    }

    private function bump(string $workspaceId): void
    {
        Workspace::query()->whereKey($workspaceId)->increment('content_version');
    }
}
