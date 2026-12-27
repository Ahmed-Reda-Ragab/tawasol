<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Workspace\Models\Workspace;
use App\Modules\Workspace\Models\WorkspaceMember;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Route;
use Tests\Fixtures\Tenancy\Note;

beforeEach(function (): void {
    Route::middleware(['web', 'auth', 'workspace'])->group(function (): void {
        Route::get('/_test/workspace', fn (CurrentWorkspace $current): string => $current->id());
        Route::get('/_test/notes/{note}', fn (Note $note): string => $note->body);
    });
});

it('sends guests to the sign-in screen', function (): void {
    $this->get('/_test/workspace')->assertRedirect(route('login'));
});

it('opens the workspace the user chose and closes it after the response', function (): void {
    $user = Workspace::factory()->create()->owner;
    $chosen = Workspace::factory()->create();
    WorkspaceMember::factory()->for($chosen)->create(['user_id' => $user->id]);
    $user->forceFill(['current_workspace_id' => $chosen->id])->save();

    $this->actingAs($user)->get('/_test/workspace')->assertOk()->assertContent($chosen->id);

    expect(app(CurrentWorkspace::class)->has())->toBeFalse();
});

it('switches a user out of a workspace they no longer belong to and remembers the switch', function (): void {
    $own = Workspace::factory()->create();
    $user = $own->owner;
    $user->forceFill(['current_workspace_id' => Workspace::factory()->create()->id])->save();

    $this->actingAs($user)->get('/_test/workspace')->assertOk()->assertContent($own->id);

    expect($user->refresh()->current_workspace_id)->toBe($own->id);
});

it('refuses users who belong to no workspace', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/_test/workspace')
        ->assertForbidden();
});

it('binds route models inside the workspace, so another workspace\'s record is not found', function (): void {
    $other = Workspace::factory()->create();
    $foreign = app(CurrentWorkspace::class)->runAs(
        $other->toContext(),
        fn (): Note => Note::query()->create(['body' => 'theirs']),
    );

    $own = Workspace::factory()->create();
    $mine = app(CurrentWorkspace::class)->runAs(
        $own->toContext(),
        fn (): Note => Note::query()->create(['body' => 'mine']),
    );

    $this->actingAs($own->owner)->get("/_test/notes/{$mine->id}")->assertOk()->assertContent('mine');
    $this->actingAs($own->owner)->get("/_test/notes/{$foreign->id}")->assertNotFound();
});
