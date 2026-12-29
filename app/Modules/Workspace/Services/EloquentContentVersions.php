<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\ContentVersions;
use App\Modules\Workspace\Models\Workspace;

/**
 * One indexed lookup by primary key; deleted workspaces answer null (soft deletes).
 */
final class EloquentContentVersions implements ContentVersions
{
    public function of(string $workspaceId): ?int
    {
        $version = Workspace::query()->whereKey($workspaceId)->value('content_version');

        return $version === null ? null : (int) $version;
    }
}
