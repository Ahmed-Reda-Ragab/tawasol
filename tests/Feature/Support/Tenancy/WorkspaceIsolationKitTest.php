<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Fixtures\Tenancy\Note;
use Tests\Fixtures\Tenancy\NotePolicy;
use Tests\Support\WorkspaceIsolation;

/*
 * The kit must pass for an isolated resource and fail for each kind of leak,
 * otherwise a green isolation test would prove nothing.
 */

beforeEach(function (): void {
    Gate::policy(Note::class, NotePolicy::class);

    Route::middleware(['web', 'auth', 'workspace'])->group(function (): void {
        // Isolated: the workspace scope and route model binding do the work.
        Route::get('/_test/notes', fn (): string => Note::query()->pluck('body')->implode(', '));
        Route::get('/_test/notes/{note}', fn (Note $note): string => $note->body);
        Route::put('/_test/notes/{note}', fn (Request $request, Note $note): string => tap($note)->update(['body' => $request->input('body')])->body);
        Route::delete('/_test/notes/{note}', fn (Note $note): string => (string) $note->delete());

        // Leaky: the scope is switched off and nothing else checks.
        Route::get('/_test/leaky/notes', fn (): string => Note::withoutWorkspaceScope()->pluck('body')->implode(', '));
        Route::get('/_test/leaky/notes/{id}', fn (string $id): string => Note::withoutWorkspaceScope()->findOrFail($id)->body);
        Route::put('/_test/leaky/notes/{id}', fn (Request $request, string $id): string => tap(Note::withoutWorkspaceScope()->findOrFail($id))->update(['body' => $request->input('body')])->body);

        // Leaky load, but the policy catches it.
        Route::get('/_test/guarded/notes/{id}', function (string $id): string {
            $note = Note::withoutWorkspaceScope()->findOrFail($id);
            Gate::authorize('view', $note);

            return $note->body;
        });
    });
});

function isolatedNoteRoutes(WorkspaceIsolation $check): WorkspaceIsolation
{
    return $check
        ->list('/_test/notes', fn (Note $note): string => $note->body)
        ->view(fn (Note $note): string => "/_test/notes/{$note->id}")
        ->update(fn (Note $note): string => "/_test/notes/{$note->id}", ['body' => 'changed by an outsider'])
        ->delete(fn (Note $note): string => "/_test/notes/{$note->id}");
}

/**
 * @param  Closure(): void  $check
 */
function expectIsolationFailure(Closure $check, string $because): void
{
    try {
        $check();
    } catch (AssertionFailedError $failure) {
        expect($failure->getMessage())->toContain($because);

        return;
    }

    test()->fail('The isolation check passed for a resource that leaks.');
}

it('passes for a resource kept inside its workspace', function (): void {
    isolatedNoteRoutes(workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note'])))->assert();
});

it('passes when a policy stops a record loaded without the scope', function (): void {
    workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note']))
        ->view(fn (Note $note): string => "/_test/guarded/notes/{$note->id}")
        ->assert();
});

it('fails when another workspace sees the record in a list', function (): void {
    expectIsolationFailure(fn () => workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note']))
        ->list('/_test/leaky/notes', fn (Note $note): string => $note->body)
        ->assert(), 'private note');
});

it('fails when another workspace can open the record', function (): void {
    expectIsolationFailure(fn () => workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note']))
        ->view(fn (Note $note): string => "/_test/leaky/notes/{$note->id}")
        ->assert(), 'Another workspace could view the record (HTTP 200)');
});

it('fails when another workspace can change the record', function (): void {
    expectIsolationFailure(fn () => workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note']))
        ->update(fn (Note $note): string => "/_test/leaky/notes/{$note->id}", ['body' => 'changed by an outsider'])
        ->assert(), 'Another workspace could update the record (HTTP 200)');
});

it('fails when the owner cannot reach the record either, so a broken route cannot pass', function (): void {
    expectIsolationFailure(fn () => workspaceIsolation(fn (): Note => Note::query()->create(['body' => 'private note']))
        ->view(fn (Note $note): string => "/_test/notes/{$note->id}-typo")
        ->assert(), 'Expected response status code [200] but received 404');
});
