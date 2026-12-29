<?php

declare(strict_types=1);

use App\Modules\Profile\Models\Project;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/*
 * A project's cover and up to six more images (P2-02), from the profile's project form.
 * Like the profile photo, originals stay private and only webp conversions are public.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * The project form with a title; $overrides add files and choices.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function projectImagesForm(array $overrides = []): array
{
    return [
        'title' => ['ar' => 'هوية مقهى مختص', 'en' => 'Specialty café identity'],
        'summary' => ['ar' => '', 'en' => ''],
        'role' => ['ar' => '', 'en' => ''],
        'link' => '',
        'year' => '2024',
        ...$overrides,
    ];
}

/**
 * The project as stored now, with its images loaded (media is workspace-scoped, so it is
 * read inside the test's workspace).
 */
function projectImagesFresh(Project $project): Project
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn (): Project => Project::query()->with('media')->findOrFail($project->id));
}

/**
 * A stored project of the test's workspace, with $images more images already uploaded.
 */
function projectWithImages(int $images = 0, bool $cover = false): Project
{
    $project = app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function () use ($images, $cover): Project {
        $project = Project::factory()->create();

        if ($cover) {
            $project->addMedia(UploadedFile::fake()->image('cover.jpg', 800, 600))->withCustomProperties(['width' => 800, 'height' => 600])->toMediaCollection(Project::COVER);
        }

        for ($i = 1; $i <= $images; $i++) {
            $project->addMedia(UploadedFile::fake()->image("photo-{$i}.jpg", 400, 300))->withCustomProperties(['width' => 400, 'height' => 300])->toMediaCollection(Project::IMAGES);
        }

        return $project;
    });

    return projectImagesFresh($project);
}

it('stores the cover and the images privately and publishes only webp conversions', function (): void {
    $this->post(route('profile.projects.store'), projectImagesForm([
        'cover' => UploadedFile::fake()->image('cover.png', 1200, 900),
        'images' => [UploadedFile::fake()->image('a.jpg', 600, 400), UploadedFile::fake()->image('b.webp', 300, 600)],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('profile.projects.index'));

    $project = app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): ?Project => Project::query()->with('media')->first());
    $cover = $project?->getFirstMedia(Project::COVER);
    $images = $project?->getMedia(Project::IMAGES);

    expect($cover)->not->toBeNull()
        ->and($images)->toHaveCount(2)
        ->and($cover?->getCustomProperty('width'))->toBe(1200)
        ->and($cover?->getCustomProperty('height'))->toBe(900)
        ->and($cover?->file_name)->toBe('file.png')
        ->and($images?->map(fn (Media $media): array => [$media->getCustomProperty('width'), $media->getCustomProperty('height')])->all())->toBe([[600, 400], [300, 600]]);

    foreach ([$cover, ...$images ?? []] as $media) {
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());
        Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());

        foreach (array_keys(Project::IMAGE_WIDTHS) as $conversion) {
            Storage::disk('public')->assertExists($media->getPathRelativeToRoot($conversion));
        }
    }
});

it('replaces the cover with a new one, and removes it when asked', function (): void {
    $project = projectWithImages(cover: true);
    $old = $project->getFirstMedia(Project::COVER);

    $this->put(route('profile.projects.update', $project), projectImagesForm(['cover' => UploadedFile::fake()->image('new.jpg', 500, 500)]))->assertSessionHasNoErrors();

    $project = projectImagesFresh($project);
    expect($project->getMedia(Project::COVER))->toHaveCount(1)
        ->and($project->getFirstMedia(Project::COVER)?->uuid)->not->toBe($old?->uuid);

    $this->put(route('profile.projects.update', $project), projectImagesForm(['remove_cover' => '1']))->assertSessionHasNoErrors();

    expect(projectImagesFresh($project)->getMedia(Project::COVER))->toHaveCount(0);
});

it('removes the chosen images and adds new ones after the rest', function (): void {
    $project = projectWithImages(images: 3);
    [$first, $second, $third] = $project->getMedia(Project::IMAGES)->all();

    $this->put(route('profile.projects.update', $project), projectImagesForm([
        'remove_images' => [(string) $second->uuid],
        'images' => [UploadedFile::fake()->image('new.jpg', 400, 300)],
    ]))->assertSessionHasNoErrors();

    $uuids = projectImagesFresh($project)->getMedia(Project::IMAGES)->map(fn (Media $media): string => (string) $media->uuid)->all();

    expect($uuids)->toHaveCount(3)
        ->and(array_slice($uuids, 0, 2))->toBe([(string) $first->uuid, (string) $third->uuid])
        ->and($uuids)->not->toContain((string) $second->uuid);
});

it('refuses to remove an image of another project', function (): void {
    $project = projectWithImages(images: 1);
    $other = projectWithImages(images: 1);
    $foreign = (string) $other->getFirstMedia(Project::IMAGES)?->uuid;

    $this->put(route('profile.projects.update', $project), projectImagesForm(['remove_images' => [$foreign]]))
        ->assertSessionHasErrors('remove_images.0');

    expect(projectImagesFresh($other)->getMedia(Project::IMAGES))->toHaveCount(1);
});

it('keeps at most six images besides the cover', function (int $stored, int $removed, int $added, bool $accepted): void {
    $project = projectWithImages(images: $stored);
    $remove = $project->getMedia(Project::IMAGES)->take($removed)->map(fn (Media $media): string => (string) $media->uuid)->values()->all();
    $new = array_map(fn (int $i): UploadedFile => UploadedFile::fake()->image("new-{$i}.jpg", 200, 200), $added > 0 ? range(1, $added) : []);

    $response = $this->put(route('profile.projects.update', $project), projectImagesForm(['remove_images' => $remove, 'images' => $new]));

    if ($accepted) {
        $response->assertSessionHasNoErrors();
    } else {
        $response->assertSessionHasErrors('images');
    }

    expect(projectImagesFresh($project)->getMedia(Project::IMAGES))->toHaveCount($accepted ? $stored - $removed + $added : $stored);
})->with([
    'six new ones' => [0, 0, 6, true],
    'seven new ones' => [0, 0, 7, false],
    'one more than room' => [5, 0, 2, false],
    'room made by removing' => [5, 1, 2, true],
]);

it('accepts JPEG, PNG and WebP images only', function (UploadedFile $file): void {
    $this->post(route('profile.projects.store'), projectImagesForm(['cover' => $file]))->assertSessionHasErrors('cover');
    $this->post(route('profile.projects.store'), projectImagesForm(['images' => [$file]]))->assertSessionHasErrors('images.0');

    expect(app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn (): int => Project::query()->count()))->toBe(0);
})->with([
    'an SVG' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'a PDF' => fn (): UploadedFile => UploadedFile::fake()->create('brief.pdf', 10, 'application/pdf'),
    'a GIF' => fn (): UploadedFile => UploadedFile::fake()->image('animation.gif'),
    'an image too wide' => fn (): UploadedFile => UploadedFile::fake()->image('panorama.jpg', 6001, 10),
]);

it('refuses images that would go past the plan\'s storage, and keeps the project as it was', function (): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => 1]]);
    $project = projectWithImages();

    $this->put(route('profile.projects.update', $project), projectImagesForm([
        'title' => ['ar' => 'عنوان آخر'],
        'images' => [UploadedFile::fake()->image('big.jpg', 50, 50)->size(1100)],
    ]))->assertSessionHasErrors(['images' => __('media.validation.storage_full')]);

    $project = projectImagesFresh($project);
    expect($project->getMedia(Project::IMAGES))->toHaveCount(0)
        ->and($project->getTranslation('title', 'ar'))->toBe('هوية مقهى مختص');
});

it('deletes the images with their project', function (): void {
    $project = projectWithImages(images: 2, cover: true);
    $paths = $project->media->map(fn (Media $media): string => $media->getPathRelativeToRoot())->all();

    $this->delete(route('profile.projects.destroy', $project))->assertRedirect(route('profile.projects.index'));

    expect(Media::query()->count())->toBe(0);
    foreach ($paths as $path) {
        Storage::disk('local')->assertMissing($path);
    }
});

it('shows the stored images on the edit form with a way to remove each', function (): void {
    $project = projectWithImages(images: 2, cover: true);

    $this->get(route('profile.projects.edit', $project))
        ->assertOk()
        ->assertSee($project->getFirstMedia(Project::COVER)?->getUrl('thumb') ?? '-')
        ->assertSee('name="remove_cover"', false)
        ->assertSee('value="'.$project->getFirstMedia(Project::IMAGES)?->uuid.'"', false)
        ->assertSee('enctype="multipart/form-data"', false);
});
