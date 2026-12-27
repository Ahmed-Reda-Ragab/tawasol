<?php

declare(strict_types=1);

namespace App\Exceptions\Tenancy;

use RuntimeException;

/**
 * Workspace-owned data was read or written with no current workspace (Principle 14):
 * failing loudly beats returning every workspace's rows.
 */
final class MissingWorkspaceContext extends RuntimeException
{
    public static function create(): self
    {
        return new self(
            'No current workspace. Workspace-owned data is only reachable inside a dashboard request, '
            .'a queued job dispatched from one, or CurrentWorkspace::runAs().',
        );
    }
}
