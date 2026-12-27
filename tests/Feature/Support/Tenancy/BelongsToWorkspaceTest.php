<?php

declare(strict_types=1);

use App\Exceptions\Tenancy\MissingWorkspaceContext;
use App\Exceptions\Tenancy\WorkspaceMismatch;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Tests\Fixtures\Tenancy\Note;

it('refuses to read workspace data when no workspace is current', function (): void {
    Note::query()->get();
})->throws(MissingWorkspaceContext::class);

it('refuses to write workspace data when no workspace is current', function (): void {
    Note::query()->create(['body' => 'orphan']);
})->throws(MissingWorkspaceContext::class);

it('files new records under the current workspace', function (): void {
    $workspace = enterWorkspace();

    expect(Note::query()->create(['body' => 'hello'])->workspace_id)->toBe($workspace->id);
});

it('only returns the current workspace\'s records', function (): void {
    $other = enterWorkspace();
    Note::query()->create(['body' => 'not yours']);

    $mine = enterWorkspace();
    $own = Note::query()->create(['body' => 'yours']);

    expect(Note::query()->pluck('id')->all())->toBe([$own->id])
        ->and(Note::query()->find(Note::withoutWorkspaceScope()->where('workspace_id', $other->id)->value('id')))->toBeNull()
        ->and($mine->id)->not->toBe($other->id);
});

it('refuses a record aimed at another workspace', function (): void {
    $other = Workspace::factory()->create();
    enterWorkspace();

    $note = new Note(['body' => 'sneaky']);
    $note->workspace_id = $other->id;
    $note->save();
})->throws(WorkspaceMismatch::class);

it('refuses to move a record to another workspace', function (): void {
    $other = Workspace::factory()->create();
    enterWorkspace();
    $note = Note::query()->create(['body' => 'stay']);

    $note->workspace_id = $other->id;
    $note->save();
})->throws(WorkspaceMismatch::class);

it('ignores a workspace_id sent with mass assignment', function (): void {
    $other = Workspace::factory()->create();
    $workspace = enterWorkspace();

    $note = Note::query()->create(['body' => 'mass', 'workspace_id' => $other->id]);

    expect($note->workspace_id)->toBe($workspace->id);
});

it('reads across workspaces only when asked to explicitly', function (): void {
    enterWorkspace();
    Note::query()->create(['body' => 'one']);
    enterWorkspace();
    Note::query()->create(['body' => 'two']);
    app(CurrentWorkspace::class)->forget();

    expect(Note::withoutWorkspaceScope()->count())->toBe(2);
});
