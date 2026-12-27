<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use App\Support\Tenancy\WorkspaceResolver;

function memberOf(User $user, string $createdAt): Workspace
{
    $workspace = Workspace::factory()->create(['created_at' => $createdAt]);
    WorkspaceMember::factory()->for($workspace)->create(['user_id' => $user->id]);

    return $workspace;
}

it('opens the workspace the user last chose', function (): void {
    $user = User::factory()->create();
    memberOf($user, '2026-01-01 10:00:00');
    $chosen = memberOf($user, '2026-02-01 10:00:00');
    $user->forceFill(['current_workspace_id' => $chosen->id])->save();

    expect(app(WorkspaceResolver::class)->forUser($user)?->id)->toBe($chosen->id);
});

it('falls back to the user\'s oldest workspace when the chosen one is no longer theirs', function (string $reason): void {
    $user = User::factory()->create();
    $oldest = memberOf($user, '2026-01-01 10:00:00');
    memberOf($user, '2026-02-01 10:00:00');

    $chosen = match ($reason) {
        'not a member' => Workspace::factory()->create(),
        'deleted' => memberOf($user, '2025-01-01 10:00:00'),
    };
    $user->forceFill(['current_workspace_id' => $chosen->id])->save();

    if ($reason === 'deleted') {
        $chosen->delete();
    }

    expect(app(WorkspaceResolver::class)->forUser($user)?->id)->toBe($oldest->id);
})->with(['not a member', 'deleted']);

it('finds no workspace for a user who belongs to none', function (): void {
    Workspace::factory()->create();

    expect(app(WorkspaceResolver::class)->forUser(User::factory()->create()))->toBeNull();
});

it('does not find deleted workspaces by id', function (): void {
    $workspace = Workspace::factory()->create();
    $resolver = app(WorkspaceResolver::class);

    expect($resolver->find($workspace->id)?->id)->toBe($workspace->id);

    $workspace->delete();

    expect($resolver->find($workspace->id))->toBeNull();
});
