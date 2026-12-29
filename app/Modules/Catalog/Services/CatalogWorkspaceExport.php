<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Service;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Support\Arr;

/**
 * The services in the workspace export (P3-13): services.json, in the owner's
 * order, with every language; deleted services are left out.
 */
final class CatalogWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{services: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'services' => Service::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (Service $service): array => Arr::except($service->attributesToArray(), ['workspace_id']))
                ->values()
                ->all(),
        ];
    }
}
