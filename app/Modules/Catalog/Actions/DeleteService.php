<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Events\ServiceCatalogChanged;
use App\Modules\Catalog\Models\Service;

/**
 * Soft-deletes a service: it leaves every website, while leads that mention it keep the reference.
 */
final class DeleteService
{
    public function handle(Service $service): void
    {
        $service->delete();

        ServiceCatalogChanged::dispatch($service->workspace_id);
    }
}
