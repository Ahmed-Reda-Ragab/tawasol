<?php

declare(strict_types=1);

namespace App\Modules\Billing\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The plan a workspace is on changed (a trial, a payment, an expiry, staff), so what it may
 * do changed too: published websites show the "Made with Tawasol" badge or not, for one.
 * Dispatched after commit.
 */
final readonly class WorkspacePlanChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $workspaceId,
        public string $fromPlan,
        public string $toPlan,
    ) {}
}
