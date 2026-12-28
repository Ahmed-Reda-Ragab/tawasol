<?php

declare(strict_types=1);

use App\Modules\Media\Models\Media;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    $this->website = Website::factory()->create();
});

/**
 * Adds an image to a website's library the way the upload endpoint does.
 */
function mediaLibraryImage(Website $website, string $name = 'photo.jpg', int $width = 400, int $height = 300): Media
{
    /** @var Media */
    return app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image($name, $width, $height));
}

/**
 * A JPEG of the given size whose EXIF data says "rotate 90° clockwise", as a phone saves a portrait photo.
 */
function mediaSidewaysPhoto(int $width, int $height): UploadedFile
{
    ob_start();
    imagejpeg(imagecreatetruecolor($width, $height));
    $jpeg = (string) ob_get_clean();

    $tiff = "II\x2A\x00\x08\x00\x00\x00"."\x01\x00"."\x12\x01\x03\x00\x01\x00\x00\x00\x06\x00\x00\x00"."\x00\x00\x00\x00";
    $exif = "Exif\x00\x00".$tiff;

    return UploadedFile::fake()->createWithContent('portrait.jpg', substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
}

it('adds an upload to the library: original private, three webp sizes public, no client file name', function (): void {
    $response = $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image("Family\u{202E}gpj trip.jpg", 2000, 1500),
    ]);

    $image = $this->website->libraryImages()->sole();
    $folder = "workspaces/{$this->workspace->id}/{$image->uuid}";
    $response->assertCreated()->assertExactJson(['data' => [
        'uuid' => $image->uuid,
        'name' => 'Familygpj trip',
        'url' => Storage::disk('public')->url("{$folder}/conversions/file-lg.webp"),
        'thumb_url' => Storage::disk('public')->url("{$folder}/conversions/file-thumb.webp"),
        'width' => 2000,
        'height' => 1500,
        'size' => $image->size,
        'mime_type' => 'image/jpeg',
    ]]);
    expect($image->workspace_id)->toBe($this->workspace->id)
        ->and($image->file_name)->toBe('file.jpg');
    Storage::disk('local')->assertExists("{$folder}/file.jpg");
    Storage::disk('public')->assertMissing("{$folder}/file.jpg");

    foreach (['thumb' => [320, 240], 'md' => [960, 720], 'lg' => [1600, 1200]] as $conversion => [$width, $height]) {
        expect(getimagesize(Storage::disk('public')->path("{$folder}/conversions/file-{$conversion}.webp")))
            ->toMatchArray([0 => $width, 1 => $height, 'mime' => 'image/webp']);
    }
});

it('stores a dangerous client file name under the sniffed type', function (): void {
    $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image('shell.php.png', 50, 50),
    ])->assertCreated()->assertJsonPath('data.name', 'shell.php');

    expect($this->website->libraryImages()->sole()->file_name)->toBe('file.png');
});

it('keeps the display name to 120 characters', function (): void {
    $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image(str_repeat('ب', 130).'.png', 50, 50),
    ])->assertCreated()->assertJsonPath('data.name', str_repeat('ب', 120));
});

it('turns a sideways phone photo upright and reports its upright size', function (): void {
    $this->postJson(route('websites.media.store', $this->website), ['file' => mediaSidewaysPhoto(1200, 800)])
        ->assertCreated()
        ->assertJsonPath('data.width', 800)
        ->assertJsonPath('data.height', 1200);

    $image = $this->website->libraryImages()->sole();
    expect(getimagesize(Storage::disk('public')->path($image->getPathRelativeToRoot('lg'))))
        ->toMatchArray([0 => 800, 1 => 1200]);
});

it('refuses a file that is not a JPEG, PNG or WebP image, whatever its name', function (UploadedFile $file): void {
    $this->postJson(route('websites.media.store', $this->website), ['file' => $file])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file' => __('media.validation.type')]);

    expect($this->website->libraryImages()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'text named .jpg' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('photo.jpg', 'just some text, not an image'),
    'an SVG' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
    'an SVG named .png' => fn (): UploadedFile => UploadedFile::fake()->createWithContent('logo.png', '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>'),
    'a GIF' => fn (): UploadedFile => UploadedFile::fake()->image('animation.gif', 50, 50),
]);

it('refuses an image over the size limit', function (): void {
    $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image('huge.jpg', 50, 50)->size(10 * 1024 + 1),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file' => __('media.validation.too_big', ['max' => 10])]);

    expect($this->website->libraryImages()->count())->toBe(0);
});

it('refuses an image with too many pixels before converting it', function (int $width, int $height): void {
    $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image('panorama.png', $width, $height),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file' => __('media.validation.too_many_pixels', ['width' => 6000, 'height' => 6000])]);

    expect($this->website->libraryImages()->count())->toBe(0);
})->with([
    'too wide' => [6001, 10],
    'too tall' => [10, 6001],
]);

it('refuses an upload that would go past the plan\'s storage', function (int $usedKilobytes, int $uploadKilobytes): void {
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => 1]]);
    if ($usedKilobytes > 0) {
        mediaLibraryImage($this->website)->forceFill(['size' => $usedKilobytes * 1024])->save();
    }

    $this->postJson(route('websites.media.store', $this->website), [
        'file' => UploadedFile::fake()->image('one-more.jpg', 50, 50)->size($uploadKilobytes),
    ])->assertUnprocessable()->assertJsonValidationErrors(['file' => __('media.validation.storage_full')]);

    expect($this->website->libraryImages()->count())->toBe($usedKilobytes > 0 ? 1 : 0);
})->with([
    'storage already full' => [900, 10],
    'this upload crosses the limit' => [0, 1100],
]);

it('limits uploads to 30 a minute per owner', function (): void {
    for ($attempt = 1; $attempt <= 30; $attempt++) {
        $this->postJson(route('websites.media.store', $this->website))->assertUnprocessable();
    }

    $this->postJson(route('websites.media.store', $this->website))->assertTooManyRequests();
});

it('lists the website\'s library for the picker, newest first', function (): void {
    $older = mediaLibraryImage($this->website, 'older.jpg', 640, 480);
    $newer = mediaLibraryImage($this->website, 'newer.png', 300, 200);
    mediaLibraryImage(Website::factory()->create(), 'other-website.jpg');
    $folder = "workspaces/{$this->workspace->id}/{$newer->uuid}";

    $this->getJson(route('websites.media.index', $this->website))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.1.uuid', $older->uuid)
        ->assertJsonPath('data.0', [
            'uuid' => $newer->uuid,
            'name' => 'newer',
            'url' => Storage::disk('public')->url("{$folder}/conversions/file-lg.webp"),
            'thumb_url' => Storage::disk('public')->url("{$folder}/conversions/file-thumb.webp"),
            'width' => 300,
            'height' => 200,
            'size' => $newer->size,
            'mime_type' => 'image/png',
        ]);
});

it('deletes an unused image with its files', function (): void {
    $image = mediaLibraryImage($this->website);
    $folder = "workspaces/{$this->workspace->id}/{$image->uuid}";

    $this->deleteJson(route('websites.media.destroy', [$this->website, $image->uuid]))->assertNoContent();

    $this->assertModelMissing($image);
    Storage::disk('local')->assertMissing("{$folder}/file.jpg");
    Storage::disk('public')->assertMissing("{$folder}/conversions/file-lg.webp");
});

it('refuses to delete an image a section still shows, and says which', function (): void {
    $image = mediaLibraryImage($this->website);
    $page = WebsitePage::factory()->for($this->website)->create();
    PageSection::factory()->for($page, 'page')->create();
    $gallery = PageSection::factory()->for($page, 'page')->create([
        'type' => 'gallery',
        'content' => ['ar' => ['items' => [['id' => '01JGALLERYITEM0000000000AA', 'image' => $image->uuid, 'alt' => '']]]],
    ]);

    $this->deleteJson(route('websites.media.destroy', [$this->website, $image->uuid]))
        ->assertConflict()
        ->assertExactJson([
            'message' => __('media.in_use'),
            'used_in' => [['section_id' => $gallery->id, 'type' => 'gallery']],
        ]);

    $this->assertModelExists($image);
});

it('finds an image only in this website\'s library', function (string $whose): void {
    $otherImage = mediaLibraryImage(Website::factory()->create());
    $parameter = match ($whose) {
        'another website' => $otherImage->uuid,
        'nobody' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90',
        'not a uuid' => '1',
    };

    $this->deleteJson(route('websites.media.index', $this->website).'/'.$parameter)->assertNotFound();

    $this->assertModelExists($otherImage);
})->with(['another website', 'nobody', 'not a uuid']);

it('keeps the library inside its workspace', function (): void {
    workspaceIsolation(fn (): Media => mediaLibraryImage(Website::factory()->create()))
        ->view(fn (Media $image): string => route('websites.media.index', $image->model_id))
        ->update(fn (Media $image): string => route('websites.media.store', $image->model_id), [], 'POST')
        ->delete(fn (Media $image): string => route('websites.media.destroy', [$image->model_id, $image->uuid]))
        ->assert();
});

it('is only for signed-in owners', function (): void {
    $image = mediaLibraryImage($this->website);
    auth()->logout();

    $this->get(route('websites.media.index', $this->website))->assertRedirect(route('login'));
    $this->post(route('websites.media.store', $this->website))->assertRedirect(route('login'));
    $this->delete(route('websites.media.destroy', [$this->website, $image->uuid]))->assertRedirect(route('login'));
});
