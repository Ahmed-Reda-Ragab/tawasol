<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Billing\Services\PlanSync;
use Illuminate\Database\Seeder;

/**
 * The plans, their features and their prices, as billing:sync-plans copies them from the
 * config (S16-01). Tests seed it when they need the plans in the database.
 */
class BillingPlansSeeder extends Seeder
{
    public function run(PlanSync $sync): void
    {
        $sync->sync();
    }
}
