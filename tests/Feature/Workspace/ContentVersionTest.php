<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\Skill;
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

it('moves with every change to the services catalog', function (): void {
    $form = ['name' => ['ar' => 'شعار'], 'price_type' => 'on_request', 'currency' => 'EGP', 'is_active' => '1'];

    $this->post(route('services.store'), $form)->assertSessionHasNoErrors();
    $id = Service::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->value('id');
    expect(versionOf($this->workspace))->toBe(2);

    $this->put(route('services.update', $id), $form);
    $this->patch(route('services.position.update', $id), ['direction' => 'up']);
    $this->delete(route('services.destroy', $id));

    expect(versionOf($this->workspace))->toBe(5)
        ->and(versionOf($this->bystander))->toBe(1);
});

it('moves with every change to a profile list', function (): void {
    $form = ['name' => ['ar' => 'تصميم الشعارات'], 'level' => '3'];

    $this->post(route('profile.skills.store'), $form)->assertSessionHasNoErrors();
    $id = Skill::withoutWorkspaceScope()->where('workspace_id', $this->workspace->id)->value('id');
    expect(versionOf($this->workspace))->toBe(2);

    $this->put(route('profile.skills.update', $id), $form);
    $this->patch(route('profile.items.position', ['collection' => 'skills', 'item' => $id]), ['direction' => 'up']);
    $this->delete(route('profile.skills.destroy', $id));

    expect(versionOf($this->workspace))->toBe(5)
        ->and(versionOf($this->bystander))->toBe(1);
});

it('stays put when a profile list form is rejected', function (): void {
    $this->post(route('profile.experience.store'), ['role' => ['ar' => '']])->assertSessionHasErrors('role.ar');

    expect(versionOf($this->workspace))->toBe(1);
});
