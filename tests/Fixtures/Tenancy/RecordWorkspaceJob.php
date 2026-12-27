<?php

declare(strict_types=1);

namespace Tests\Fixtures\Tenancy;

use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Test job: records which workspace it ran in and, if any, writes a scoped note.
 */
final class RecordWorkspaceJob implements ShouldQueue
{
    use Queueable;

    public const string CACHE_KEY = 'fixture:job-ran-in';

    public function handle(CurrentWorkspace $current): void
    {
        Cache::put(self::CACHE_KEY, $current->get()->id ?? 'none');

        if ($current->has()) {
            Note::query()->create(['body' => 'written by a queued job']);
        }
    }
}
