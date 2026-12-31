<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

/**
 * Files that go into the workspace export next to its JSON (S27): a module tags an
 * implementation with TAG in its service provider. Runs inside the exported workspace.
 */
interface WorkspaceExportFiles
{
    /** The container tag the export collects the implementations by. */
    public const string TAG = 'workspace.export-files';

    /**
     * Path in the zip => absolute path of the file on this server. A file that is gone is skipped.
     *
     * @return iterable<string, string>
     */
    public function files(): iterable;
}
