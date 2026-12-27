<?php

declare(strict_types=1);

namespace App\Modules\Profile\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The workspace's profile changed (fields, links or photo). Published websites
 * show the profile live, so their cached pages are now stale (plan §5.9).
 */
final readonly class ProfileUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public string $workspaceId) {}
}
