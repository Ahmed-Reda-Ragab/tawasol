<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Listeners;

use App\Modules\Crm\Events\ContactErased;
use App\Modules\Reviews\Actions\DeleteReview;
use App\Modules\Reviews\Models\Review;

/**
 * A client who asked to be erased takes their reviews with them. Runs inside the erasure's
 * transaction, so a failure here undoes the erasure rather than leaving half of it.
 */
final class DeleteErasedContactReviews
{
    public function __construct(private readonly DeleteReview $delete) {}

    public function handle(ContactErased $event): void
    {
        Review::withoutWorkspaceScope()
            ->where('workspace_id', $event->workspaceId)
            ->whereIn('lead_id', $event->leadIds)
            ->get()
            ->each($this->delete->handle(...));
    }
}
