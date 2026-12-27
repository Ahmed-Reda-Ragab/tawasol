<?php

declare(strict_types=1);

use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Tenancy\Note;
use Tests\Fixtures\Tenancy\NotePolicy;

beforeEach(function (): void {
    Gate::policy(Note::class, NotePolicy::class);

    // Loads the note without the workspace scope, as a job or admin code might.
    Route::middleware(['web', 'auth', 'workspace'])->get('/_test/unscoped-notes/{id}', function (string $id): string {
        $note = Note::withoutWorkspaceScope()->findOrFail($id);
        Gate::authorize('view', $note);

        return $note->body;
    });
});

function noteIn(Workspace $workspace, string $body): Note
{
    return app(CurrentWorkspace::class)->runAs(
        $workspace->toContext(),
        fn (): Note => Note::query()->create(['body' => $body]),
    );
}

it('lets members act on their own workspace\'s records', function (): void {
    $own = Workspace::factory()->create();
    $note = noteIn($own, 'mine');

    $this->actingAs($own->owner)->get("/_test/unscoped-notes/{$note->id}")->assertOk()->assertContent('mine');
});

it('answers not found, not forbidden, for another workspace\'s record loaded without the scope', function (): void {
    $note = noteIn(Workspace::factory()->create(), 'theirs');
    $own = Workspace::factory()->create();

    $this->actingAs($own->owner)->get("/_test/unscoped-notes/{$note->id}")->assertNotFound();
});

it('allows record-less abilities only inside a workspace', function (): void {
    $workspace = Workspace::factory()->create();

    expect(Gate::forUser($workspace->owner)->inspect('create', Note::class)->status())->toBe(404);

    enterWorkspace($workspace);

    expect(Gate::forUser($workspace->owner)->allows('create', Note::class))->toBeTrue();
});
