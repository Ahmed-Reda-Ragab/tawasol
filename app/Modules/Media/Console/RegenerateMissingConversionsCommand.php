<?php

declare(strict_types=1);

namespace App\Modules\Media\Console;

use App\Modules\Media\Models\Media;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;

/**
 * Queues the conversions an upload is still missing (P2-03), for example after a job
 * failed or the queue was down. Runs every hour (MediaServiceProvider).
 *
 * Reads across workspaces (system code), and queues each file's job inside its own
 * workspace, so the job finds the file again. Uploads younger than
 * media.regenerate_after_minutes are left alone: their first job may still be waiting.
 */
#[Signature('media:regenerate-missing {--dry-run : List the files without queueing anything}')]
#[Description('Queue the image conversions that are missing, on the media queue')]
class RegenerateMissingConversionsCommand extends Command
{
    public function handle(WorkspaceResolver $workspaces, CurrentWorkspace $current, FileManipulator $files): int
    {
        $before = now()->subMinutes((int) config('media.regenerate_after_minutes', 10));
        $dryRun = (bool) $this->option('dry-run');
        $queued = 0;

        Media::withoutWorkspaceScope()
            ->where('created_at', '<=', $before)
            ->chunkById(200, function (Collection $chunk) use ($workspaces, $current, $files, $dryRun, &$queued): void {
                foreach ($chunk as $media) {
                    /** @var Media $media */
                    $workspace = $workspaces->find($media->workspace_id);

                    if ($workspace === null) {
                        continue;
                    }

                    $missing = $current->runAs($workspace, fn (): array => $this->missingConversions($media));

                    if ($missing === []) {
                        continue;
                    }

                    $this->line(sprintf('%s %s: %s', $dryRun ? 'Would queue' : 'Queued', (string) $media->uuid, implode(', ', $missing)));
                    $queued++;

                    if (! $dryRun) {
                        $current->runAs($workspace, static fn () => $files->createDerivedFiles($media, $missing, onlyMissing: true, queueAll: true));
                    }
                }
            });

        $this->info($dryRun ? "{$queued} file(s) have missing conversions." : "Queued the missing conversions of {$queued} file(s).");

        return self::SUCCESS;
    }

    /**
     * The names of the file's conversions that were never marked as made.
     *
     * @return list<string>
     */
    private function missingConversions(Media $media): array
    {
        return array_values(ConversionCollection::createForMedia($media)
            ->filter(static fn (Conversion $conversion): bool => $conversion->shouldBePerformedOn($media->collection_name))
            ->reject(static fn (Conversion $conversion): bool => $media->hasGeneratedConversion($conversion->getName()))
            ->map(static fn (Conversion $conversion): string => $conversion->getName())
            ->all());
    }
}
