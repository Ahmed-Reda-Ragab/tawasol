<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Workspace\Contracts\WorkspaceExportFiles;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * The files visitors sent with their forms, in the workspace export (S27).
 */
final class SubmissionFilesExport implements WorkspaceExportFiles
{
    private const int CHUNK = 200;

    /**
     * Unique in the zip even when two files have the same name.
     */
    public static function zipPath(FormSubmission $submission, Media $file): string
    {
        return "submission-files/{$submission->id}/{$file->id}-{$file->name}";
    }

    public function files(): iterable
    {
        foreach (FormSubmission::query()->select(['id', 'workspace_id'])->has('media')->with('media')->lazyById(self::CHUNK) as $submission) {
            foreach ($submission->media as $file) {
                yield self::zipPath($submission, $file) => $file->getPath();
            }
        }
    }
}
