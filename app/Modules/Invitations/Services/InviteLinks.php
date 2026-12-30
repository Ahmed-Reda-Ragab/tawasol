<?php

declare(strict_types=1);

namespace App\Modules\Invitations\Services;

use App\Models\User;
use App\Modules\Invitations\Contracts\ColleagueInvitations;
use App\Modules\Invitations\Models\InvitedColleague;
use App\Modules\Invitations\Models\InviteLink;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use Illuminate\Support\Str;

final class InviteLinks implements ColleagueInvitations
{
    private const int CODE_LENGTH = 10;

    public function __construct(
        private readonly WorkspaceOwners $owners,
    ) {}

    /**
     * The current workspace's link.
     */
    public function current(): InviteLink
    {
        return InviteLink::query()->first()
            ?? InviteLink::query()->createOrFirst([], ['code' => Str::lower(Str::random(self::CODE_LENGTH))]);
    }

    /**
     * What the workspace's link brought.
     *
     * @return array{joined: int, published: int, rewards_this_year: int}
     */
    public function results(string $workspaceId): array
    {
        $colleagues = InvitedColleague::query()->where('inviter_workspace_id', $workspaceId);

        return [
            'joined' => (clone $colleagues)->count(),
            'published' => (clone $colleagues)->whereNotNull('rewarded_at')->count(),
            'rewards_this_year' => (clone $colleagues)->where('inviter_rewarded_at', '>', now()->subYear())->count(),
        ];
    }

    public function inviterName(string $code): ?string
    {
        return $this->inviter($code)['owner']->name ?? null;
    }

    public function recordJoin(string $code, User $user, string $workspaceId): void
    {
        $inviter = $this->inviter($code);

        if ($inviter === null || self::mailbox($inviter['owner']->email) === self::mailbox($user->email)) {
            return;
        }

        InvitedColleague::query()->create(['inviter_workspace_id' => $inviter['workspace'], 'joined_workspace_id' => $workspaceId]);
    }

    /**
     * @return array{workspace: string, owner: User}|null
     */
    private function inviter(string $code): ?array
    {
        $workspaceId = strlen($code) === self::CODE_LENGTH
            ? InviteLink::withoutWorkspaceScope()->where('code', $code)->value('workspace_id')
            : null;
        $owner = is_string($workspaceId) ? $this->owners->ownerOf($workspaceId) : null;

        return $owner === null ? null : ['workspace' => $workspaceId, 'owner' => $owner];
    }

    /**
     * The mailbox an address reaches: "+anything" is dropped, and Gmail's dots.
     */
    private static function mailbox(string $email): string
    {
        [$name, $domain] = [Str::beforeLast(Str::lower(trim($email)), '@'), Str::afterLast(Str::lower(trim($email)), '@')];
        $name = Str::before($name, '+');

        return in_array($domain, ['gmail.com', 'googlemail.com'], true)
            ? str_replace('.', '', $name).'@gmail.com'
            : $name.'@'.$domain;
    }
}
