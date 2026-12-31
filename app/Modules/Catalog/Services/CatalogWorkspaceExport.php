<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceAddon;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Support\Arr;

/**
 * The services in the workspace export (P3-13): services.json, in the owner's
 * order, with every language and
 * their add-ons; deleted services are left out.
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
                ->with('addons')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (Service $service): array => [
                    ...Arr::except($service->attributesToArray(), ['workspace_id']),
                    'addons' => $service->addons->map(static fn (ServiceAddon $addon): array => Arr::except($addon->attributesToArray(), ['workspace_id', 'service_id']))->all(),
                ])
                ->values()
                ->all(),
        ];
    }
}
