<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Profile\Actions\OpenProfile;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Workspace\Models\Workspace;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
});

it('creates the profile on first use with the owner\'s name in the workspace language', function (): void {
    $workspace = enterWorkspace(Workspace::factory()->create(['default_locale' => 'en']));
    $owner = User::factory()->create(['name' => 'Omar Khaled']);

    $profile = app(OpenProfile::class)->handle($owner);

    expect($profile->workspace_id)->toBe($workspace->id)
        ->and($profile->getTranslations('name'))->toBe(['en' => 'Omar Khaled'])
        ->and(app(OpenProfile::class)->handle($owner)->id)->toBe($profile->id);
});

it('allows only one profile per workspace', function (): void {
    enterWorkspace();
    ProfessionalProfile::factory()->create();

    ProfessionalProfile::factory()->create();
})->throws(UniqueConstraintViolationException::class);

it('keeps the avatar original private and publishes only re-encoded squares', function (): void {
    enterWorkspace();
    $profile = ProfessionalProfile::factory()->create();

    $avatar = $profile->addMedia(UploadedFile::fake()->image('family-photo.jpg', 900, 600))
        ->toMediaCollection(ProfessionalProfile::AVATAR);

    Storage::disk('local')->assertExists($avatar->getPathRelativeToRoot());
    Storage::disk('public')->assertMissing($avatar->getPathRelativeToRoot());
    Storage::disk('public')->assertExists($avatar->getPathRelativeToRoot('avatar'));
    Storage::disk('public')->assertExists($avatar->getPathRelativeToRoot('thumb'));

    [$width, $height] = getimagesizefromstring((string) Storage::disk('public')->get($avatar->getPathRelativeToRoot('avatar'))) ?: [0, 0];

    expect($profile->avatarUrl())->toEndWith('/file-avatar.webp')
        ->and($profile->avatarUrl('thumb'))->toEndWith('/file-thumb.webp')
        ->and([$width, $height])->toBe([512, 512]);
});

it('replaces the previous avatar instead of keeping both', function (): void {
    enterWorkspace();
    $profile = ProfessionalProfile::factory()->create();

    $first = $profile->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection(ProfessionalProfile::AVATAR);
    $profile->addMedia(UploadedFile::fake()->image('b.png'))->toMediaCollection(ProfessionalProfile::AVATAR);

    expect($profile->fresh()?->getMedia(ProfessionalProfile::AVATAR))->toHaveCount(1);
    Storage::disk('public')->assertMissing($first->getPathRelativeToRoot('avatar'));
});

it('has no avatar URL until one is uploaded', function (): void {
    enterWorkspace();

    expect(ProfessionalProfile::factory()->create()->avatarUrl())->toBeNull();
});
