<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Enums\WorkspaceRole;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use Illuminate\Database\UniqueConstraintViolationException;

it('makes the owner a member of their workspace', function (): void {
    $workspace = Workspace::factory()->create();

    expect($workspace->hasMember($workspace->owner))->toBeTrue()
        ->and($workspace->members()->sole()->role)->toBe(WorkspaceRole::Owner);
});

it('does not treat other users as members', function (): void {
    $workspace = Workspace::factory()->create();

    expect($workspace->hasMember(User::factory()->create()))->toBeFalse();
});

it('lets a user join a workspace only once', function (): void {
    $workspace = Workspace::factory()->create();

    WorkspaceMember::factory()->for($workspace)->create(['user_id' => $workspace->owner_id]);
})->throws(UniqueConstraintViolationException::class);

it('removes a user\'s memberships when the user is deleted', function (): void {
    $member = WorkspaceMember::factory()->create();

    $member->user->delete();

    expect(WorkspaceMember::query()->whereKey($member->id)->exists())->toBeFalse();
});

it('clears the current workspace of users when a workspace is removed for good', function (): void {
    $workspace = Workspace::factory()->create();
    $workspace->owner->forceFill(['current_workspace_id' => $workspace->id])->save();

    $workspace->forceDelete();

    expect($workspace->owner->refresh()->current_workspace_id)->toBeNull();
});

it('uses ULIDs so workspace ids cannot be guessed', function (): void {
    expect(Workspace::factory()->create()->id)->toMatch('/^[0-9a-hjkmnp-tv-z]{26}$/');
});
