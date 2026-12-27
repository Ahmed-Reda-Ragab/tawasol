<?php

declare(strict_types=1);

namespace App\Modules\Billing\Contracts;

use App\Modules\Billing\DTOs\WorkspacePlan;
use App\Support\Tenancy\WorkspaceContext;
use Closure;

/**
 * What a workspace's plan includes (plan §9.1). Every feature or limit check
 * goes through here, never through `if ($plan === …)`:
 *
 *     $entitlements->for($workspace)->allows('branding.remove');      // bool
 *     $entitlements->for($workspace)->limit('websites.max');          // ?int, null = unlimited
 *     $entitlements->for($workspace)->remaining('websites.max');      // ?int, needs a meter
 */
interface Entitlements
{
    public function for(WorkspaceContext $workspace): WorkspacePlan;

    /**
     * Tell Billing how to count the usage behind a limit, so remaining() works.
     * The module that owns the data registers it (Sites counts websites…).
     * It runs inside the workspace being measured, so it may use scoped
     * queries such as `Website::count()`.
     *
     * @param  Closure(WorkspaceContext): int  $meter
     */
    public function meterUsing(string $limit, Closure $meter): void;
}
