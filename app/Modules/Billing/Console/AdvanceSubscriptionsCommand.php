<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\Downgrades;
use App\Modules\Billing\Services\PlanCreditLedger;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Throwable;

/**
 * The daily billing run (S16-02, S16-03, S16-06), safe to run twice: moves every current
 * subscription whose dates have passed (trial over, period over, past due too long, grace
 * over, canceled period over), sends the prepaid reminders that are due, starts the free days
 * (plan_credits) of the workspaces that can use them now, then unpublishes the
 * websites over the limit of the downgrades whose day has come. Each subscription runs in its
 * own workspace; one failing is reported and tried again the next day while the others go on.
 */
#[Signature('billing:advance')]
#[Description('Move subscriptions whose dates have passed, send renewal reminders and enforce downgrades')]
class AdvanceSubscriptionsCommand extends Command
{
    public function handle(SubscriptionLifecycle $lifecycle, PlanCreditLedger $credits, Downgrades $downgrades, CurrentWorkspace $current, WorkspaceResolver $workspaces): int
    {
        $now = now();
        $moves = 0;
        $reminders = 0;
        $failed = 0;

        Subscription::withoutWorkspaceScope()->whereNull('ended_at')->chunkById(200, function (Collection $subscriptions) use ($lifecycle, $current, $workspaces, $now, &$moves, &$reminders, &$failed): void {
            foreach ($subscriptions as $subscription) {
                /** @var Subscription $subscription */
                $workspace = $workspaces->find($subscription->workspace_id);

                if ($workspace === null) {
                    continue;
                }

                try {
                    $current->runAs($workspace, static function () use ($lifecycle, $subscription, $now, &$moves, &$reminders): void {
                        $moves += $lifecycle->advance($subscription, $now);
                        $reminders += $lifecycle->sendPeriodReminders($subscription, $now) ? 1 : 0;
                    });
                } catch (Throwable $exception) {
                    report($exception);
                    $this->error(sprintf('Could not advance subscription %s: %s', $subscription->id, $exception->getMessage()));
                    $failed++;
                }
            }
        });

        // Before the downgrades: free days that start now keep the websites published.
        $credited = $credits->useWaitingEverywhere();
        $failed += $credited['failed'];

        $unpublished = $downgrades->enforceDue();

        $this->info(sprintf('Moved subscriptions %d time(s), sent %d reminder(s), unpublished %d website(s).', $moves, $reminders, $unpublished));

        if ($credited['used'] > 0) {
            $this->info(sprintf('Started the free days of %d workspace(s).', $credited['used']));
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
