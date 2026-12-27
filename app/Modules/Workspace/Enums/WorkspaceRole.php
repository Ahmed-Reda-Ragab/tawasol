<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Enums;

/**
 * A member's role in a workspace. Owner only in the MVP; staff roles come with teams.
 */
enum WorkspaceRole: string
{
    case Owner = 'owner';
}
