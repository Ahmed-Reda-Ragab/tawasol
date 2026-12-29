<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Workspace\Actions\CancelWorkspaceDeletion;
use App\Modules\Workspace\Actions\RequestWorkspaceDeletion;
use App\Modules\Workspace\Http\Requests\RequestWorkspaceDeletionRequest;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Deleting the workspace, and the account with its last workspace (P3-13), from the
 * account settings. store() asks, with the owner's password, and starts the grace
 * period; destroy() keeps the workspace while the grace period runs. Owner only.
 */
class WorkspaceDeletionController extends Controller
{
    public function store(RequestWorkspaceDeletionRequest $request, CurrentWorkspace $current, RequestWorkspaceDeletion $deletion): RedirectResponse
    {
        [$workspace, $owner] = $this->ownedWorkspace($request, $current);

        $purgeAfter = $deletion->handle($workspace, $owner);

        return to_route('settings.account')->with('status', __('data.deletion.requested', [
            'date' => LocalizedFormatter::current()->date($purgeAfter),
        ]));
    }

    public function destroy(Request $request, CurrentWorkspace $current, CancelWorkspaceDeletion $cancel): RedirectResponse
    {
        [$workspace, $owner] = $this->ownedWorkspace($request, $current);

        $cancel->handle($workspace, $owner);

        return to_route('settings.account')->with('status', __('data.deletion.cancelled'));
    }

    /**
     * The current workspace and the signed-in user, who must own it.
     *
     * @return array{0: Workspace, 1: User}
     */
    private function ownedWorkspace(Request $request, CurrentWorkspace $current): array
    {
        /** @var User $user */
        $user = $request->user();
        $workspace = Workspace::query()->findOrFail($current->id());

        abort_unless($workspace->owner_id === $user->id, 403);

        return [$workspace, $user];
    }
}
