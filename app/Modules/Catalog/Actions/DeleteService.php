<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Models\Service;

/**
 * Soft-deletes a service: it leaves every website, while leads that mention it keep the reference.
 * Its image is deleted, so it no longer counts towards the plan's storage (S25).
 */
final class DeleteService
{
    public function handle(Service $service): void
    {
        $service->delete();
        $service->clearMediaCollection(Service::IMAGE);

        ServiceCatalogChanged::dispatch($service->workspace_id);
    }
}
