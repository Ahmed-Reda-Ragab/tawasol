<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use App\Modules\Media\Contracts\StorageUsage;
use App\Modules\Media\Models\Media;

/**
 * Sums the originals of the current workspace through the workspace-scoped media model,
 * so it never counts another workspace's files and throws outside a workspace.
 */
final class WorkspaceStorageUsage implements StorageUsage
{
    public function bytesUsed(): int
    {
        return (int) Media::query()->sum('size');
    }
}
