<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Actions;

use App\Modules\Reviews\Models\Review;

/**
 * Stores what the client wrote, once. It stays hidden until the owner publishes it.
 */
final class SubmitReview
{
    /**
     * False when the review was already sent or its link has expired. The update itself checks
     * it, so two sends at once keep only the first.
     */
    public function handle(Review $review, int $rating, string $body, string $displayName): bool
    {
        return Review::withoutWorkspaceScope()
            ->whereKey($review->id)
            ->whereNull('submitted_at')
            ->where('expires_at', '>', now())
            ->update(['rating' => $rating, 'body' => $body, 'display_name' => $displayName, 'submitted_at' => now()]) === 1;
    }
}
