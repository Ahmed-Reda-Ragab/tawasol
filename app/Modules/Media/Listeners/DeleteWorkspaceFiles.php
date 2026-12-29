<?php

declare(strict_types=1);

namespace App\Modules\Media\Listeners;

use App\Modules\Media\Models\Media;
use App\Modules\Workspace\Events\WorkspacePurging;
use Illuminate\Support\Facades\Storage;

/**
 * Deletes every file of a workspace that is being purged (P3-13): its folder,
 * workspaces/{id}/ (WorkspacePathGenerator), on the originals and conversions
 * disks and on any other disk its uploads name, with the workspace export zips
 * kept there. The media rows go with the workspace's rows afterwards.
 */
final class DeleteWorkspaceFiles
{
    public function handle(WorkspacePurging $event): void
    {
        $uploads = Media::withoutWorkspaceScope()->where('workspace_id', $event->workspaceId);

        $disks = collect([config('media.disks.originals'), config('media.disks.conversions')])
            ->merge((clone $uploads)->distinct()->pluck('disk'))
            ->merge((clone $uploads)->whereNotNull('conversions_disk')->distinct()->pluck('conversions_disk'))
            ->filter(static fn (mixed $disk): bool => is_string($disk) && $disk !== '')
            ->unique();

        foreach ($disks as $disk) {
            Storage::disk($disk)->deleteDirectory('workspaces/'.$event->workspaceId);
        }
    }
}
