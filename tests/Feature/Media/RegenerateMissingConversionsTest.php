<?php

declare(strict_types=1);

use App\Modules\Media\Models\Media;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
});

/**
 * A library image of a new website in the workspace, uploaded while the queue held
 * its conversions back.
 */
function regenerateUpload(Workspace $workspace): Media
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), function (): Media {
        /** @var Media */
        return app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('studio.jpg', 800, 600));
    });
}

/**
 * Makes the image's conversions, as its queued job does.
 */
function regenerateConvert(Workspace $workspace, Media $image): void
{
    app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($image): void {
        (new PerformConversionsJob(ConversionCollection::createForMedia($image), $image))->handle(app(FileManipulator::class));
    });
}

it('queues the missing conversions of older uploads in every workspace on the media queue', function (): void {
    $first = regenerateUpload($sara = Workspace::factory()->create());
    $second = regenerateUpload(Workspace::factory()->create());
    Queue::fake();
    $this->travel(11)->minutes();

    $this->artisan('media:regenerate-missing')
        ->expectsOutput("Queued {$first->uuid}: thumb, md, lg")
        ->expectsOutput("Queued {$second->uuid}: thumb, md, lg")
        ->expectsOutput('Queued the missing conversions of 2 file(s).')
        ->assertSuccessful();

    Queue::assertPushedOn('media', PerformConversionsJob::class);
    Queue::assertPushed(PerformConversionsJob::class, 2);

    app(CurrentWorkspace::class)->runAs($sara->toContext(), function () use ($sara, $first): void {
        Queue::pushed(PerformConversionsJob::class)
            ->each(fn (PerformConversionsJob $job): bool => $job->handle(app(FileManipulator::class)));

        Storage::disk('public')->assertExists("workspaces/{$sara->id}/{$first->uuid}/conversions/file-lg.webp");
    });
});

it('leaves alone recent uploads and uploads whose conversions exist', function (): void {
    $workspace = Workspace::factory()->create();
    $done = regenerateUpload($workspace);
    regenerateConvert($workspace, $done);
    $this->travel(11)->minutes();
    regenerateUpload($workspace);
    Queue::fake();

    $this->artisan('media:regenerate-missing')
        ->expectsOutput('Queued the missing conversions of 0 file(s).')
        ->assertSuccessful();

    Queue::assertNothingPushed();
});

it('queues only the conversions that are still missing', function (): void {
    $workspace = Workspace::factory()->create();
    $image = regenerateUpload($workspace);
    app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn (): Media => $image->markAsConversionGenerated('thumb')->markAsConversionGenerated('lg'));
    Queue::fake();
    $this->travel(11)->minutes();

    $this->artisan('media:regenerate-missing')
        ->expectsOutput("Queued {$image->uuid}: md")
        ->assertSuccessful();

    Queue::assertPushed(PerformConversionsJob::class, 1);
});

it('lists the files without queueing anything on a dry run', function (): void {
    $image = regenerateUpload(Workspace::factory()->create());
    Queue::fake();
    $this->travel(11)->minutes();

    $this->artisan('media:regenerate-missing', ['--dry-run' => true])
        ->expectsOutput("Would queue {$image->uuid}: thumb, md, lg")
        ->expectsOutput('1 file(s) have missing conversions.')
        ->assertSuccessful();

    Queue::assertNothingPushed();
});

it('runs every hour, one run at a time', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'media:regenerate-missing'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
