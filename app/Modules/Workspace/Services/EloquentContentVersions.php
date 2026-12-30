<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\ContentVersions;
use App\Modules\Workspace\Models\Workspace;

/**
 * One indexed lookup by primary key; deleted workspaces answer null (soft deletes),
 * and so do workspaces waiting to be purged (P3-13), which takes their websites offline.
 */
final class EloquentContentVersions implements ContentVersions
{
    public function of(string $workspaceId): ?int
    {
        $version = Workspace::query()->whereKey($workspaceId)->whereNull('deletion_requested_at')->value('content_version');

        return $version === null ? null : (int) $version;
    }

    public function ofMany(array $workspaceIds): array
    {
        $versions = [];

        foreach (array_chunk($workspaceIds, 1000) as $ids) {
            foreach (Workspace::query()->whereKey($ids)->whereNull('deletion_requested_at')->pluck('content_version', 'id') as $id => $version) {
                $versions[(string) $id] = (int) $version;
            }
        }

        return $versions;
    }
}
