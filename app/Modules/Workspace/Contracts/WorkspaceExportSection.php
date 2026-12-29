<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Contracts;

/**
 * One part of the workspace export (P3-13): each module that owns workspace data
 * tags an implementation with TAG in its service provider, and the export job
 * writes every file it returns into the zip. Runs inside the exported workspace,
 * so workspace-scoped queries see that workspace only.
 */
interface WorkspaceExportSection
{
    /** The container tag the export job collects the sections by. */
    public const string TAG = 'workspace.export-sections';

    /**
     * The section's files: the key names a JSON file in the zip ("leads" is
     * written to leads.json) and the value is its content, with decrypted values
     * and without the workspace id.
     *
     * @return array<string, mixed>
     */
    public function export(): array;
}
