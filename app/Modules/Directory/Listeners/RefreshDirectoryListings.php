<?php

declare(strict_types=1);

namespace App\Modules\Directory\Listeners;

use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Directory\Actions\RefreshListing;
use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Profile\Events\ProfileUpdated;
use App\Modules\Sites\Events\WebsitePublished;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Throwable;

/**
 * Keeps the directory's search text and cards up to date when an owner changes their profile
 * or services or publishes. Never fails the change that raised the event.
 */
final class RefreshDirectoryListings
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly RefreshListing $refresh,
    ) {}

    public function handleProfileUpdated(ProfileUpdated $event): void
    {
        $this->refreshAll($event->workspaceId);
    }

    public function handleServiceCatalogChanged(ServiceCatalogChanged $event): void
    {
        $this->refreshAll($event->workspaceId);
    }

    public function handleWebsitePublished(WebsitePublished $event): void
    {
        $this->refreshAll($event->workspaceId);
    }

    private function refreshAll(string $workspaceId): void
    {
        try {
            $workspace = $this->workspaces->find($workspaceId);

            if ($workspace === null) {
                return;
            }

            $this->current->runAs($workspace, function (): void {
                DirectoryListing::query()->get()->each($this->refresh->handle(...));
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
