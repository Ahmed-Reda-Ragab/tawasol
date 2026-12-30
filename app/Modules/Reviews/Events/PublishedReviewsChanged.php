<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * What a workspace's websites show under client reviews changed: one was published, hidden or
 * deleted. Cached public pages refresh on it.
 */
final readonly class PublishedReviewsChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $workspaceId) {}
}
