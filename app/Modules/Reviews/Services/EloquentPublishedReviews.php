<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Services;

use App\Modules\Reviews\Contracts\PublishedReviews;
use App\Modules\Reviews\DTOs\PublishedReview;
use App\Modules\Reviews\Models\Review;

final class EloquentPublishedReviews implements PublishedReviews
{
    public function forWebsite(string $websiteId, int $limit): array
    {
        return array_values(Review::query()
            ->published()
            ->where('website_id', $websiteId)
            ->latest('submitted_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(static fn (Review $review): PublishedReview => new PublishedReview((string) $review->display_name, (int) $review->rating, (string) $review->body))
            ->all());
    }

    public function counts(array $websiteIds): array
    {
        if ($websiteIds === []) {
            return [];
        }

        return Review::withoutWorkspaceScope()
            ->published()
            ->whereIn('website_id', $websiteIds)
            ->toBase()
            ->selectRaw('website_id, count(*) as aggregate')
            ->groupBy('website_id')
            ->pluck('aggregate', 'website_id')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }
}
