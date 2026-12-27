<?php

declare(strict_types=1);

use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Context;
use Tests\Fixtures\Tenancy\Note;
use Tests\Fixtures\Tenancy\RecordWorkspaceJob;

beforeEach(function (): void {
    config(['queue.default' => 'database']);
});

/**
 * Process one job the way a separate worker process would: nothing of the
 * dispatching request survives, only the job payload.
 */
function workOneJob(): void
{
    app(CurrentWorkspace::class)->forget();
    Context::flush();

    test()->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
}

it('runs a queued job in the workspace it was dispatched from', function (): void {
    $workspace = enterWorkspace();
    RecordWorkspaceJob::dispatch();

    workOneJob();

    expect(Cache::get(RecordWorkspaceJob::CACHE_KEY))->toBe($workspace->id)
        ->and(Note::withoutWorkspaceScope()->sole()->workspace_id)->toBe($workspace->id);
});

it('does not carry one job\'s workspace into the next job in the same worker', function (): void {
    enterWorkspace();
    RecordWorkspaceJob::dispatch();
    app(CurrentWorkspace::class)->forget();
    RecordWorkspaceJob::dispatch();

    workOneJob();
    test()->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();

    expect(Cache::get(RecordWorkspaceJob::CACHE_KEY))->toBe('none');
});

it('runs a job with no workspace when its workspace was deleted after dispatch', function (): void {
    $workspace = enterWorkspace();
    RecordWorkspaceJob::dispatch();
    $workspace->delete();

    workOneJob();

    expect(Cache::get(RecordWorkspaceJob::CACHE_KEY))->toBe('none')
        ->and(Note::withoutWorkspaceScope()->exists())->toBeFalse();
});
