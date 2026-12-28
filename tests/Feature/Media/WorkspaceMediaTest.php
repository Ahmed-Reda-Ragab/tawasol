<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Media\Models\Media;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Tenancy\Note;

beforeEach(function (): void {
    Storage::fake('public');
});

function attachPhoto(string $originalName = 'national-id-scan.jpg'): Media
{
    /** @var Media */
    return Note::query()->create(['body' => 'with a photo'])
        ->addMedia(UploadedFile::fake()->image($originalName))
        ->toMediaCollection();
}

it('files an upload under its workspace and a uuid, never under the original name', function (): void {
    $workspace = enterWorkspace();

    $media = attachPhoto();

    expect($media->workspace_id)->toBe($workspace->id)
        ->and($media->getPathRelativeToRoot())->toBe("workspaces/{$workspace->id}/{$media->uuid}/file.jpg")
        ->and($media->getUrl())->not->toContain('national-id-scan')
        ->and($media->name)->toBe('national-id-scan');

    Storage::disk('public')->assertExists($media->getPathRelativeToRoot());
});

it('keeps one workspace\'s files out of another\'s queries', function (): void {
    $owner = Workspace::factory()->create();
    app(CurrentWorkspace::class)->runAs($owner->toContext(), fn (): Media => attachPhoto());

    enterWorkspace();

    expect(Media::query()->count())->toBe(0)
        ->and(Media::withoutWorkspaceScope()->count())->toBe(1);
});

it('stores the owning model as an alias, not a class name', function (): void {
    enterWorkspace();

    expect(attachPhoto()->model_type)->toBe('fixture_note');
});

it('meters the workspace\'s storage for the plan in whole megabytes, rounded up', function (): void {
    $workspace = enterWorkspace();
    attachPhoto()->forceFill(['size' => 1536 * 1024])->save();
    attachPhoto()->forceFill(['size' => 200 * 1024])->save();
    app(CurrentWorkspace::class)->runAs(
        Workspace::factory()->create()->toContext(),
        fn (): bool => attachPhoto()->forceFill(['size' => 50 * 1024 * 1024])->save(),
    );

    expect(app(Entitlements::class)->for($workspace->toContext())->remaining('storage.mb'))->toBe(200 - 2);
});
