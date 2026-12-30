<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Services;

use App\Modules\Reviews\Models\Review;
use App\Modules\Workspace\Contracts\WorkspaceExportSection;
use Illuminate\Support\Arr;

/**
 * Client reviews and the invitations to write one, in the workspace export: reviews.json. The
 * hash of the client's link is left out.
 */
final class ReviewsWorkspaceExport implements WorkspaceExportSection
{
    /**
     * @return array{reviews: list<array<string, mixed>>}
     */
    public function export(): array
    {
        return [
            'reviews' => array_values(Review::query()->oldest('id')->get()
                ->map(static fn (Review $review): array => Arr::except($review->attributesToArray(), ['workspace_id', 'token_hash']))
                ->all()),
        ];
    }
}
