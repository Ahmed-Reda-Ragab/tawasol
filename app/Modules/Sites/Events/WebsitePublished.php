<?php

declare(strict_types=1);

namespace App\Modules\Sites\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A website's draft went online as a new version (P1-09): version 1 is its first
 * publish, a later one an update or a publish after unpublishing. Dispatched after commit.
 */
final readonly class WebsitePublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $websiteId,
        public string $workspaceId,
        public int $versionNumber,
        public int $publishedBy,
    ) {}
}
