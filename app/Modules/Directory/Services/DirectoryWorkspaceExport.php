<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Modules\Directory\Models\DirectoryListing;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Support\Arr;

/**
 * The websites in the directory, in the workspace export: directory.json. What Tawasol derives
 * or keeps for staff is left out.
 */
final class DirectoryWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{directory: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'directory' => array_values(DirectoryListing::query()->oldest('id')->get()
                ->map(static fn (DirectoryListing $listing): array => Arr::only($listing->attributesToArray(), ['website_id', 'category', 'governorate', 'works_online', 'listed_at', 'removed_at']))
                ->all()),
        ];
    }
}
