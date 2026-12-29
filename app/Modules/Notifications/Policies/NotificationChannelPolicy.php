<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Policies;

use App\Models\User;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceRecordPolicy;
use Illuminate\Auth\Access\Response;

/**
 * Notification settings (P1-18, plan §8.7: workspace policies on all settings).
 * Every member may see them; only the workspace owner may connect Telegram or
 * change a channel and its alerts (admins join with team roles in Phase 3).
 * Another workspace's channel is not found.
 */
final class NotificationChannelPolicy extends WorkspaceRecordPolicy
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceOwners $owners,
    ) {}

    public function viewAny(User $user): Response
    {
        return $this->withinWorkspace();
    }

    /**
     * Connecting a new channel (Telegram).
     */
    public function create(User $user): Response
    {
        $within = $this->withinWorkspace();

        return $within->allowed() ? $this->ownsWorkspace($user) : $within;
    }

    /**
     * Its options, its alerts and the test message.
     */
    public function update(User $user, NotificationChannel $channel): Response
    {
        $inWorkspace = $this->inCurrentWorkspace($channel);

        return $inWorkspace->allowed() ? $this->ownsWorkspace($user) : $inWorkspace;
    }

    /**
     * Disconnecting it.
     */
    public function delete(User $user, NotificationChannel $channel): Response
    {
        return $this->update($user, $channel);
    }

    private function ownsWorkspace(User $user): Response
    {
        $owner = $this->owners->ownerOf($this->current->id());

        return $owner !== null && $owner->is($user)
            ? Response::allow()
            : Response::deny(__('notifications.settings.owner_only'));
    }
}
