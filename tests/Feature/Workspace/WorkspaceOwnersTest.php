<?php

declare(strict_types=1);

use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Modules\Workspace\Models\Workspace;

it('finds the owner of a workspace', function (): void {
    $workspace = Workspace::factory()->create();
    Workspace::factory()->create();

    expect(app(WorkspaceOwners::class)->ownerOf($workspace->id)?->is($workspace->owner))->toBeTrue();
});

it('knows no owner for a deleted or unknown workspace', function (): void {
    $workspace = Workspace::factory()->create();
    $workspace->delete();

    expect(app(WorkspaceOwners::class)->ownerOf($workspace->id))->toBeNull()
        ->and(app(WorkspaceOwners::class)->ownerOf('01J00000000000000000000000'))->toBeNull();
});
