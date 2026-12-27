<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Services;

use App\Modules\Workspace\Contracts\WorkspaceDirectory;
use App\Modules\Workspace\Models\Workspace;

final class EloquentWorkspaceDirectory implements WorkspaceDirectory
{
    public function count(): int
    {
        return Workspace::query()->count();
    }
}
