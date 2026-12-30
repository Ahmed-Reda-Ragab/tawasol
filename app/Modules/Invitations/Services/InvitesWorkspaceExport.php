<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Services;

use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use App\Support\Tenancy\CurrentWorkspace;

/**
 * The workspace's invite link and what it brought, in the workspace export: invites.json. Only
 * counts: who joined is their own business.
 */
final class InvitesWorkspaceExport implements WorkspaceExportSection
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly InviteLinks $links,
    ) {}

    /**
     * @return array{invites: array<string, int|string>}
     */
    public function export(): array
    {
        return [
            'invites' => ['code' => $this->links->current()->code, ...$this->links->results($this->current->require()->id)],
        ];
    }
}
