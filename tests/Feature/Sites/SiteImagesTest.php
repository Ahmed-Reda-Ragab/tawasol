<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\SiteImage;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\ImageSet;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace();
    $this->website = Website::factory()->create();
});

/**
 * The uuid of a new image in the website's library.
 */
function siteImageUuid(Website $website, int $width = 400, int $height = 300): string
{
    return (string) app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('photo.jpg', $width, $height))->uuid;
}

/**
 * The public URL of one of the image's webp conversions.
 */
function siteImageUrl(string $uuid, string $conversion): string
{
    return Storage::disk('public')->url('workspaces/'.test()->workspace->id."/{$uuid}/conversions/file-{$conversion}.webp");
}

it('loads every image of a page in one query', function (): void {
    $uuids = [siteImageUuid($this->website), siteImageUuid($this->website), siteImageUuid($this->website)];
    $images = app(ImageSet::class);
    $this->expectsDatabaseQueryCount(1);

    $images->preload([
        'ar' => ['title' => 'مرحبًا', 'image' => $uuids[0], 'items' => [['id' => '01JGALLERYITEM0000000000AA', 'image' => $uuids[1]]]],
        'en' => ['image' => $uuids[2], 'count' => 3, 'shown' => true],
    ]);

    foreach ($uuids as $uuid) {
        expect($images->find($uuid))->toBeInstanceOf(SiteImage::class);
    }
});

it('loads an image that was not preloaded with one query, and remembers what it did not find', function (): void {
    $uuid = siteImageUuid($this->website);
    $images = app(ImageSet::class);
    $this->expectsDatabaseQueryCount(2);

    $found = [$images->find($uuid), $images->find($uuid)];
    $missing = [$images->find('0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'), $images->find('0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'), $images->find('not-a-uuid')];

    expect($found)->each->toBeInstanceOf(SiteImage::class)
        ->and($missing)->each->toBeNull();
});

it('gives the 960 px webp as src and every size in srcset', function (): void {
    $uuid = siteImageUuid($this->website, 2000, 1500);

    expect(app(ImageSet::class)->find($uuid))->toEqual(new SiteImage(
        uuid: $uuid,
        src: siteImageUrl($uuid, 'md'),
        srcset: siteImageUrl($uuid, 'thumb').' 320w, '.siteImageUrl($uuid, 'md').' 960w, '.siteImageUrl($uuid, 'lg').' 1600w',
        width: 960,
        height: 720,
        full: siteImageUrl($uuid, 'lg'),
    ));
});

it('gives the lg webp as the full-size image of a small original too', function (): void {
    $uuid = siteImageUuid($this->website, 500, 300);

    expect(app(ImageSet::class)->find($uuid)?->full)->toBe(siteImageUrl($uuid, 'lg'));
});

it('uses src as the full-size image when none is given', function (): void {
    $image = new SiteImage('0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90', '/md.webp', '/md.webp 960w', 960, 720);

    expect($image->full)->toBe('/md.webp');
});

it('never claims a width a small image does not have', function (): void {
    $uuid = siteImageUuid($this->website, 500, 300);

    $image = app(ImageSet::class)->find($uuid);

    expect($image?->srcset)->toBe(siteImageUrl($uuid, 'thumb').' 320w, '.siteImageUrl($uuid, 'md').' 500w')
        ->and([$image?->width, $image?->height])->toBe([500, 300])
        ->and(getimagesize(Storage::disk('public')->path("workspaces/{$this->workspace->id}/{$uuid}/conversions/file-lg.webp")))
        ->toMatchArray([0 => 500, 1 => 300]);
});

it('resolves only website library images of the current workspace', function (): void {
    $otherWorkspaceImage = app(CurrentWorkspace::class)->runAs(
        Workspace::factory()->create()->toContext(),
        fn (): string => siteImageUuid(Website::factory()->create()),
    );
    $avatar = ProfessionalProfile::factory()->create()
        ->addMedia(UploadedFile::fake()->image('me.jpg', 300, 300))
        ->toMediaCollection(ProfessionalProfile::AVATAR);

    expect(app(ImageSet::class)->find($otherWorkspaceImage))->toBeNull()
        ->and(app(ImageSet::class)->find((string) $avatar->uuid))->toBeNull();
});

it('prints a responsive, lazy image with an escaped alt text', function (): void {
    $uuid = siteImageUuid($this->website, 2000, 1500);

    $view = $this->blade(
        '<x-sites.image :uuid="$uuid" alt="Sara & <b>team</b>" sizes="(min-width: 1024px) 50vw, 100vw" class="w-full rounded-site" />',
        ['uuid' => $uuid],
    );

    $view->assertSee(
        '<img src="'.siteImageUrl($uuid, 'md').'" srcset="'.siteImageUrl($uuid, 'thumb').' 320w, '.siteImageUrl($uuid, 'md').' 960w, '.siteImageUrl($uuid, 'lg').' 1600w"'
        .' sizes="(min-width: 1024px) 50vw, 100vw" width="960" height="720" loading="lazy" decoding="async" alt="Sara &amp; &lt;b&gt;team&lt;/b&gt;" class="w-full rounded-site">',
        false,
    );
});

it('keeps an empty alt text for a decorative image', function (): void {
    $view = $this->blade('<x-sites.image :uuid="$uuid" />', ['uuid' => siteImageUuid($this->website)]);

    $view->assertSee('alt=""', false);
});

it('asks for an upload in the owner\'s preview when the image is empty or gone', function (?string $uuid): void {
    $html = (string) $this->blade('<x-sites.image :uuid="$uuid" class="aspect-video" :preview="true" />', ['uuid' => $uuid]);

    expect($html)->toContain(__('media.placeholder'))
        ->toContain('class="flex flex-col items-center justify-center gap-2 border border-dashed border-line bg-surface p-6 text-center text-sm text-muted rounded-site aspect-video"')
        ->not->toContain('<img');
})->with([
    'empty' => [null],
    'deleted' => ['0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'],
]);

it('prints nothing on a public page when the image is empty or gone', function (?string $uuid): void {
    $html = (string) $this->blade('<x-sites.image :uuid="$uuid" :preview="false" />', ['uuid' => $uuid]);

    expect(trim($html))->toBe('');
})->with([
    'empty' => [null],
    'deleted' => ['0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'],
]);

it('preloads the images of the visible sections before rendering them', function (): void {
    $shown = siteImageUuid($this->website);
    $hidden = siteImageUuid($this->website);
    $section = fn (string $uuid, bool $visible): PageSection => (new PageSection)->forceFill([
        'id' => (string) Str::ulid(),
        'website_id' => $this->website->id,
        'type' => 'hero',
        'variant' => 'centered',
        'schema_version' => 1,
        'content' => ['en' => ['title' => 'Hello', 'image' => $uuid]],
        'is_visible' => $visible,
    ]);
    $images = app(ImageSet::class);

    app(SectionRenderer::class)->renderSections('minimal', [$section($shown, true), $section($hidden, false)], new SiteContext(Locale::English, null));
    DB::enableQueryLog();

    expect($images->find($shown))->toBeInstanceOf(SiteImage::class)
        ->and(DB::getQueryLog())->toBeEmpty()
        ->and($images->find($hidden))->toBeInstanceOf(SiteImage::class)
        ->and(DB::getQueryLog())->toHaveCount(1);
});
