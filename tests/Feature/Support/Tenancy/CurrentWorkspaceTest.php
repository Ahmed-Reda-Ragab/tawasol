<?php

declare(strict_types=1);

use App\Exceptions\Tenancy\MissingWorkspaceContext;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Illuminate\Support\Facades\Context;
use Tests\Fixtures\Tenancy\Note;

it('runs code inside a workspace and restores the previous one afterwards', function (): void {
    $outer = enterWorkspace();
    $inner = Workspace::factory()->create();
    $current = app(CurrentWorkspace::class);

    $seen = $current->runAs($inner->toContext(), function (WorkspaceContext $workspace): string {
        Note::query()->create(['body' => 'inside']);

        return $workspace->id;
    });

    expect($seen)->toBe($inner->id)
        ->and($current->id())->toBe($outer->id)
        ->and(Note::withoutWorkspaceScope()->sole()->workspace_id)->toBe($inner->id);
});

it('restores the previous workspace even when the code fails', function (): void {
    $current = app(CurrentWorkspace::class);
    $workspace = Workspace::factory()->create();

    try {
        $current->runAs($workspace->toContext(), fn (): never => throw new RuntimeException('boom'));
    } catch (RuntimeException) {
        // expected
    }

    expect($current->has())->toBeFalse();
});

it('carries the workspace id in the hidden context so queued jobs inherit it', function (): void {
    $workspace = enterWorkspace();

    expect(Context::getHidden(CurrentWorkspace::CONTEXT_KEY))->toBe($workspace->id);

    app(CurrentWorkspace::class)->forget();

    expect(Context::hasHidden(CurrentWorkspace::CONTEXT_KEY))->toBeFalse();
});

it('says clearly when there is no current workspace', function (): void {
    app(CurrentWorkspace::class)->id();
})->throws(MissingWorkspaceContext::class, 'No current workspace');
