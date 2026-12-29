<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Services\PlanSync;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Copies config/plans.php and config/billing.php into the plans, plan_features and
 * plan_prices tables (S16-01). Run it after a deploy that changes either file; it is safe
 * to run again.
 */
#[Signature('billing:sync-plans')]
#[Description('Copy the plans, their features and their prices from the config into the database')]
class SyncPlansCommand extends Command
{
    public function handle(PlanSync $sync): int
    {
        $counts = $sync->sync();

        $this->info(sprintf('Synced %d plan(s), %d feature(s) and %d price(s).', $counts['plans'], $counts['features'], $counts['prices']));

        return self::SUCCESS;
    }
}
