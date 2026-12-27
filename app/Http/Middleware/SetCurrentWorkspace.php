<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opens the signed-in user's workspace for the rest of the request (plan §12.5).
 *
 * Runs after `auth` and before route model binding (bootstrap/app.php), so
 * bound models are already limited to this workspace. The resolver only
 * returns workspaces the user is a member of; when it falls back to another
 * one, that choice is saved. The previous workspace (normally none) is put
 * back once the response is built.
 */
class SetCurrentWorkspace
{
    public function __construct(
        private readonly WorkspaceResolver $workspaces,
        private readonly CurrentWorkspace $current,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, Response::HTTP_UNAUTHORIZED);

        $workspace = $this->workspaces->forUser($user);
        abort_if($workspace === null, Response::HTTP_FORBIDDEN, __('workspace.none'));

        if ($user->current_workspace_id !== $workspace->id) {
            $user->forceFill(['current_workspace_id' => $workspace->id])->save();
        }

        return $this->current->runAs($workspace, static fn (): Response => $next($request));
    }
}
