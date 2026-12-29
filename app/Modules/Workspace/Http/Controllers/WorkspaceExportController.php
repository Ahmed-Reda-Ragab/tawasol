<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Modules\Workspace\Jobs\BuildWorkspaceExport;
use App\Modules\Workspace\Services\WorkspaceExports;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The export of the whole workspace (P3-13), for its owner only. store() queues
 * BuildWorkspaceExport, which emails a signed link; show() serves the zip from
 * that link to the owner, signed in to the same workspace, while the link works.
 * Asking, building and downloading are each audited.
 */
class WorkspaceExportController extends Controller
{
    public function store(Request $request, CurrentWorkspace $current, WorkspaceOwners $owners, AuditLog $audit): RedirectResponse
    {
        $workspace = $current->require();
        $owner = $this->owner($request, $workspace, $owners);

        $audit->record($owner->id, 'workspace.export_requested', AuditLog::WORKSPACE, $workspace->id);

        BuildWorkspaceExport::dispatch($owner->id);

        return to_route('settings.data')->with('status', __('data.workspace_export.requested', ['email' => $owner->email]));
    }

    public function show(Request $request, string $export, CurrentWorkspace $current, WorkspaceOwners $owners, WorkspaceExports $exports, AuditLog $audit): StreamedResponse
    {
        $workspace = $current->require();
        $owner = $this->owner($request, $workspace, $owners);

        abort_unless($exports->exists($workspace->id, $export), 404);

        $audit->record($owner->id, 'workspace.export_downloaded', AuditLog::WORKSPACE, $workspace->id, ['export' => $export]);

        return $exports->disk()->download(
            $exports->path($workspace->id, $export),
            'tawasol-export-'.now()->format('Y-m-d').'.zip',
            ['Cache-Control' => 'no-store, private'],
        );
    }

    /**
     * The signed-in user, who must own the workspace: members who are not the
     * owner (teams, later) may not take its data out.
     */
    private function owner(Request $request, WorkspaceContext $workspace, WorkspaceOwners $owners): User
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($owners->ownerOf($workspace->id)?->is($user) === true, 403);

        return $user;
    }
}
