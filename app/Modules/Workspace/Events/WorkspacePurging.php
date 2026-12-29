<?php

declare(strict_types=1);

namespace App\Modules\Workspace\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A workspace is about to be purged (P3-13): its grace period is over and its rows
 * are deleted right after the listeners return. Modules that keep files or data
 * outside the database delete them now, while the rows still say where they are.
 * Dispatched synchronously; a listener that throws stops the purge, which is tried
 * again the next day.
 */
final readonly class WorkspacePurging
{
    use Dispatchable;

    public function __construct(public string $workspaceId) {}
}
