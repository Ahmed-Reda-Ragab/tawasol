<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Listeners;

use App\Models\User;
use App\Modules\Billing\Contracts\PlanCredits;
use App\Modules\Invitations\Mail\InviteRewardMail;
use App\Modules\Invitations\Models\InvitedColleague;
use App\Modules\Sites\Events\WebsitePublished;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Rewards both sides once an invited colleague, with a confirmed email, publishes their first
 * website: plan days for the colleague, and for the inviter up to the yearly limit. The row is
 * locked and marked first, so publishing again never pays twice. Never fails the publish.
 */
final class RewardInvitedColleague
{
    private const string SOURCE = 'invite';

    public function __construct(
        private readonly PlanCredits $credits,
        private readonly WorkspaceOwners $owners,
    ) {}

    public function handle(WebsitePublished $event): void
    {
        try {
            DB::transaction(fn () => $this->reward($event->workspaceId), attempts: 3);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function reward(string $workspaceId): void
    {
        $colleague = InvitedColleague::query()->where('joined_workspace_id', $workspaceId)->whereNull('rewarded_at')->lockForUpdate()->first();

        if ($colleague === null || $this->owners->ownerOf($workspaceId)?->hasVerifiedEmail() !== true) {
            return;
        }

        $colleague->forceFill(['rewarded_at' => now()])->save();
        $this->give($workspaceId, $colleague->id, forInviting: false);

        $inviter = $colleague->inviter_workspace_id;

        if ($inviter !== null && $this->belowLimit($inviter)) {
            $colleague->forceFill(['inviter_rewarded_at' => now()])->save();
            $this->give($inviter, $colleague->id, forInviting: true);
        }
    }

    private function belowLimit(string $inviterWorkspaceId): bool
    {
        // Locked, so two colleagues publishing at once cannot both take the last reward.
        $rewards = InvitedColleague::query()
            ->where('inviter_workspace_id', $inviterWorkspaceId)
            ->where('inviter_rewarded_at', '>', now()->subYear())
            ->lockForUpdate()
            ->count();

        return $rewards < (int) config('invitations.max_rewards_per_year', 6);
    }

    private function give(string $workspaceId, string $key, bool $forInviting): void
    {
        $days = (int) config('invitations.reward_days', 14);
        $owner = $this->owners->ownerOf($workspaceId);

        if ($days < 1 || ! $owner instanceof User) {
            return;
        }

        $inUse = $this->credits->give($workspaceId, $days, self::SOURCE, $key);

        Mail::to($owner)->queue(new InviteRewardMail($days, $forInviting, $inUse));
    }
}
