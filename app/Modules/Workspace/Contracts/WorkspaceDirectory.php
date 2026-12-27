<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

use App\Modules\Workspace\DTOs\WorkspaceSummary;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Read-only view of all workspaces for Tawasol staff (admin area, P0-14).
 * Never use it in owner-facing code: it ignores workspace boundaries.
 * Deleted workspaces are left out.
 */
interface WorkspaceDirectory
{
    public function count(): int;

    /**
     * Newest first, filtered by workspace name or owner email when a term is given.
     *
     * @return LengthAwarePaginator<int, WorkspaceSummary>
     */
    public function search(?string $term, int $perPage = 25): LengthAwarePaginator;
}
