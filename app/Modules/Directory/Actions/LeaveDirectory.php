<?php

declare(strict_types=1);

namespace App\Modules\Directory\Actions;

use App\Modules\Directory\Models\DirectoryListing;

/**
 * The owner takes a website out of the directory. A row staff removed stays, so leaving and
 * joining again does not undo what staff did.
 */
final class LeaveDirectory
{
    public function handle(string $websiteId): void
    {
        DirectoryListing::query()->where('website_id', $websiteId)->whereNull('removed_at')->delete();
    }
}
