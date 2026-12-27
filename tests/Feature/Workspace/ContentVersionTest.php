<?php

declare(strict_types=1);

use App\Modules\Workspace\Models\Workspace;
use Illuminate\Support\Facades\Storage;

/*
 * workspaces.content_version keys the public page cache (plan §5.9): it must
 * move whenever content shown live on websites changes, and only then.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = Workspace::factory()->create();
    $this->bystander = Workspace::factory()->create();
    $this->actingAs($this->workspace->owner);
});

function versionOf(Workspace $workspace): int
{
    return (int) $workspace->fresh()?->content_version;
}

it('moves when the profile is saved, for that workspace only', function (): void {
    $before = versionOf($this->workspace);

    $this->put(route('profile.update'), ['name' => ['ar' => 'سارة']])->assertSessionHasNoErrors();

    expect(versionOf($this->workspace))->toBe($before + 1)
        ->and(versionOf($this->bystander))->toBe(1);
});

it('moves when the profile photo is removed', function (): void {
    $before = versionOf($this->workspace);

    $this->delete(route('profile.photo.destroy'));

    expect(versionOf($this->workspace))->toBe($before + 1);
});

it('stays put when the profile form is rejected', function (): void {
    $before = versionOf($this->workspace);

    $this->put(route('profile.update'), ['name' => ['ar' => '']])->assertSessionHasErrors('name.ar');

    expect(versionOf($this->workspace))->toBe($before);
});
