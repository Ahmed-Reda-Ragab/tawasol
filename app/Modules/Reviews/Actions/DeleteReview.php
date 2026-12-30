<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Actions;

use App\Modules\Reviews\Events\PublishedReviewsChanged;
use App\Modules\Reviews\Models\Review;

/**
 * Deletes a review at the client's request.
 */
final class DeleteReview
{
    public function handle(Review $review): void
    {
        $review->delete();

        if ($review->isPublished()) {
            PublishedReviewsChanged::dispatch($review->workspace_id);
        }
    }
}
