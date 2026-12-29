<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Media\Models\Media;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();

    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function queuedImagesInWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

function queuedImagesWebsite(): Website
{
    return queuedImagesInWorkspace(fn (): Website => Website::factory()->create());
}

/**
 * Adds an image to the library; with the queue faked, its conversions wait.
 */
function queuedImagesUpload(Website $website, int $width = 1200, int $height = 800): Media
{
    /** @var Media */
    return queuedImagesInWorkspace(fn (): Media => app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('studio.jpg', $width, $height)));
}

/**
 * Makes the image's conversions, as the queued job does.
 */
function queuedImagesConvert(Media $image): void
{
    queuedImagesInWorkspace(function (): void {
        Queue::pushed(PerformConversionsJob::class)
            ->each(fn (PerformConversionsJob $job): bool => $job->handle(app(FileManipulator::class)));
    });
    $image->refresh();
}

it('makes the conversions of an upload in a queued job on the media queue', function (): void {
    $website = queuedImagesWebsite();

    $this->postJson(route('websites.media.store', $website), ['file' => UploadedFile::fake()->image('studio.jpg', 1200, 800)])
        ->assertCreated();

    Queue::assertPushedOn('media', PerformConversionsJob::class);
    Queue::assertPushed(PerformConversionsJob::class, 1);

    $image = queuedImagesInWorkspace(fn (): Media => Media::query()->sole());
    expect($image->getGeneratedConversions()->filter()->all())->toBe([]);
    Storage::disk('public')->assertMissing("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-thumb.webp");
});

it('gives the picker the owner-only address of an image until its conversions exist', function (): void {
    $website = queuedImagesWebsite();

    $response = $this->postJson(route('websites.media.store', $website), ['file' => UploadedFile::fake()->image('studio.jpg', 1200, 800)])
        ->assertCreated();

    $uuid = $response->json('data.uuid');
    $response->assertJsonPath('data.thumb_url', route('websites.media.show', ['website' => $website, 'media' => $uuid, 'size' => 'thumb']))
        ->assertJsonPath('data.url', route('websites.media.show', ['website' => $website, 'media' => $uuid, 'size' => 'lg']));

    queuedImagesConvert(queuedImagesInWorkspace(fn (): Media => Media::query()->sole()));

    $this->getJson(route('websites.media.index', $website))
        ->assertJsonPath('data.0.thumb_url', Storage::disk('public')->url("workspaces/{$this->workspace->id}/{$uuid}/conversions/file-thumb.webp"));
});

it('shows the owner the original while the conversions wait, privately, then the conversion', function (): void {
    $website = queuedImagesWebsite();
    $image = queuedImagesUpload($website);
    $address = route('websites.media.show', ['website' => $website, 'media' => $image->uuid, 'size' => 'thumb']);

    $response = $this->get($address)->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Disposition', 'inline; filename=file.jpg');

    expect($response->headers->get('Cache-Control'))->toContain('private')->not->toContain('public')
        ->and($response->streamedContent())->toBe(Storage::disk('local')->get($image->getPathRelativeToRoot()));

    queuedImagesConvert($image);

    $this->get($address)->assertRedirect(Storage::disk('public')->url("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-thumb.webp"));
});

it('finds an image for the owner only in this website\'s library', function (): void {
    $website = queuedImagesWebsite();
    $other = queuedImagesUpload(queuedImagesWebsite());

    $this->get(route('websites.media.show', ['website' => $website, 'media' => $other->uuid]))->assertNotFound();
    $this->get(route('websites.media.show', ['website' => $website, 'media' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90']))->assertNotFound();
});

it('keeps the owner\'s view of an image inside the workspace', function (): void {
    workspaceIsolation(fn (): Media => app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('studio.jpg', 400, 300)))
        ->view(fn (Media $image): string => route('websites.media.show', ['website' => $image->model_id, 'media' => $image->uuid]))
        ->assert();
});

it('sends guests to the sign-in page instead of the original', function (): void {
    $image = queuedImagesUpload(queuedImagesWebsite());
    auth()->logout();

    $this->get(route('websites.media.show', ['website' => $image->model_id, 'media' => $image->uuid]))->assertRedirect(route('login'));
});

it('leaves a waiting image out of the public page and does not cache the page until it is ready', function (): void {
    $image = null;
    $website = queuedImagesInWorkspace(function () use (&$image): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create();
        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar')->locales());
        $website->update(['slug' => 'sara']);
        $image = app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('studio.jpg', 1200, 800));
        $hero = PageSection::query()->where('website_id', $website->id)->where('type', 'hero')->sole();
        $hero->update(['variant' => 'split', 'content' => ['ar' => [...$hero->content['ar'], 'image' => (string) $image->uuid, 'image_alt' => 'الاستوديو']]]);
        app(PublishWebsite::class)->handle($website, test()->workspace->owner);

        return $website->refresh();
    });
    $home = route('sites.page', ['site' => 'sara']);
    $cacheKey = fn (): string => app(PublicSitePage::class)->cacheKey($website, 1, Locale::Arabic, (int) $this->workspace->fresh()->content_version, Request::create($home));

    $waiting = (string) $this->get($home)->assertOk()->getContent();

    expect($waiting)->not->toContain('alt="الاستوديو"', route('websites.media.show', ['website' => $website, 'media' => $image->uuid]), (string) $image->uuid)
        ->and(Cache::get($cacheKey()))->toBeNull();

    queuedImagesConvert($image);
    app()->forgetScopedInstances();

    $ready = (string) $this->get($home)->assertOk()->getContent();

    expect($ready)->toContain('alt="الاستوديو"', "{$image->uuid}/conversions/file-md.webp")
        ->and(Cache::get($cacheKey()))->toBeString()->toContain('alt="الاستوديو"', "{$image->uuid}/conversions/file-md.webp", 'form-token:pending:');
});

it('shows the owner\'s preview with the waiting image\'s original', function (): void {
    $website = queuedImagesInWorkspace(fn (): Website => app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar')->locales()));
    $image = queuedImagesUpload($website);
    queuedImagesInWorkspace(function () use ($website, $image): void {
        $hero = PageSection::query()->where('website_id', $website->id)->where('type', 'hero')->sole();
        $hero->update(['variant' => 'split', 'content' => ['ar' => [...$hero->content['ar'], 'image' => (string) $image->uuid]]]);
    });

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertSee('src="'.route('websites.media.show', ['website' => $website, 'media' => $image->uuid, 'size' => 'md']).'"', false);
});

it('stores originals and conversions on the disks named in config/media.php', function (): void {
    config([
        'filesystems.disks.vault' => ['driver' => 'local', 'root' => storage_path('framework/testing/disks/vault')],
        'filesystems.disks.cdn' => ['driver' => 'local', 'root' => storage_path('framework/testing/disks/cdn'), 'url' => 'https://cdn.example.com'],
        'media.disks.originals' => 'vault',
        'media.disks.conversions' => 'cdn',
    ]);
    Storage::fake('vault');
    Storage::fake('cdn', ['url' => 'https://cdn.example.com']);

    $image = queuedImagesUpload(queuedImagesWebsite());

    expect($image->disk)->toBe('vault')
        ->and($image->conversions_disk)->toBe('cdn');
    Storage::disk('vault')->assertExists($image->getPathRelativeToRoot());
    Storage::disk('local')->assertMissing($image->getPathRelativeToRoot());

    queuedImagesConvert($image);

    Storage::disk('cdn')->assertExists("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-md.webp");
    Storage::disk('public')->assertMissing("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-md.webp");
});

it('defaults to the private local disk for originals and the public disk for conversions', function (): void {
    expect(config('media.disks.originals'))->toBe('local')
        ->and(config('media.disks.conversions'))->toBe('public')
        ->and(config('media-library.queue_name'))->toBe('media');
});
