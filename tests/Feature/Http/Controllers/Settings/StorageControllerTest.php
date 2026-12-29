<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Media\Models\Media;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Tenancy\Note;

beforeEach(function (): void {
    Storage::fake('public');
});

function storageOwner(string $locale = 'en'): Workspace
{
    return Workspace::factory()->for(User::factory()->state(['locale' => $locale]), 'owner')->create();
}

/**
 * Stores a file of the given size, in megabytes, in the workspace.
 */
function storageFile(Workspace $workspace, float $megabytes): void
{
    app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($megabytes): void {
        /** @var Media $media */
        $media = Note::query()->create(['body' => 'with a file'])
            ->addMedia(UploadedFile::fake()->image('photo.jpg'))
            ->toMediaCollection();
        $media->forceFill(['size' => (int) ($megabytes * 1024 * 1024)])->save();
    });
}

it('shows the megabytes the workspace\'s uploads take against the plan\'s limit, with a meter', function (): void {
    $workspace = storageOwner();
    storageFile($workspace, 30);
    storageFile($workspace, 20.25);

    $this->actingAs($workspace->owner)
        ->get(route('settings.storage'))
        ->assertOk()
        ->assertSeeText('50.3 MB of 200 MB used')
        ->assertSeeText('26% used')
        ->assertSee('role="progressbar"', false)
        ->assertSee('aria-valuenow="26"', false)
        ->assertSee('style="width: 26%"', false)
        ->assertSee('bg-brand-600', false)
        ->assertDontSeeText(__('settings.storage.warning', [], 'en'));
});

it('counts only the workspace\'s own files', function (): void {
    $workspace = storageOwner();
    storageFile($workspace, 10);
    storageFile(Workspace::factory()->create(), 150);

    $this->actingAs($workspace->owner)
        ->get(route('settings.storage'))
        ->assertSeeText('10.0 MB of 200 MB used')
        ->assertSee('aria-valuenow="5"', false);
});

it('warns near the limit and says uploads are refused once it is reached', function (float $megabytes, int $percent, string $color, string $note): void {
    $workspace = storageOwner();
    storageFile($workspace, $megabytes);

    $this->actingAs($workspace->owner)
        ->get(route('settings.storage'))
        ->assertSee('aria-valuenow="'.$percent.'"', false)
        ->assertSee($color, false)
        ->assertSeeText(__("settings.storage.{$note}", [], 'en'));
})->with([
    'at 80%' => [160, 80, 'bg-amber-500', 'warning'],
    'at the limit' => [200, 100, 'bg-red-600', 'full'],
    'past the limit, kept at 100%' => [260, 100, 'bg-red-600', 'full'],
]);

it('shows the usage alone on a plan without a storage limit', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => null]]);
    $workspace = storageOwner();
    storageFile($workspace, 12);

    $this->actingAs($workspace->owner)
        ->get(route('settings.storage'))
        ->assertOk()
        ->assertSeeText(__('settings.storage.used_unlimited', ['used' => '12.0'], 'en'))
        ->assertDontSee('role="progressbar"', false);
});

it('speaks Arabic to an Arabic-speaking owner', function (): void {
    $workspace = storageOwner('ar');
    storageFile($workspace, 50);

    $this->actingAs($workspace->owner)
        ->get(route('settings.storage'))
        ->assertSeeText('المستخدَم 50.0 ميجابايت من 200 ميجابايت')
        ->assertSeeText('مستخدَم 25%');
});

it('links the storage page from the other settings pages', function (): void {
    $this->actingAs(storageOwner()->owner)
        ->get(route('settings.account'))
        ->assertSee('href="'.route('settings.storage').'"', false);
});

it('sends guests to the sign-in page', function (): void {
    $this->get(route('settings.storage'))->assertRedirect(route('login'));
});
