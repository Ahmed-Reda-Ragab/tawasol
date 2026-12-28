<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;

/**
 * Takes a published website offline (plan §5.8). Everything is kept, including the
 * last published version, so publishing again is one click. Only a published website
 * changes: a suspension stays with platform staff.
 */
final class UnpublishWebsite
{
    public function handle(Website $website): void
    {
        if ($website->status !== WebsiteStatus::Published) {
            return;
        }

        $website->forceFill(['status' => WebsiteStatus::Unpublished])->save();
    }
}
