<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Actions;

use App\Modules\Reviews\Events\PublishedReviewsChanged;
use App\Modules\Reviews\Models\Review;

/**
 * Shows a client's review on the website, or hides it. The text is never changed.
 */
final class PublishReview
{
    public function handle(Review $review, bool $publish): void
    {
        if (! $review->isSubmitted()) {
            return;
        }

        $changes = $review->isPublished() !== $publish;
        $review->decided_at = now();

        if ($changes) {
            $review->published_at = $publish ? now() : null;
        }

        $review->save();

        if ($changes) {
            PublishedReviewsChanged::dispatch($review->workspace_id);
        }
    }
}
