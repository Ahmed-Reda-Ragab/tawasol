<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Console;

use App\Modules\Notifications\Actions\QueueDeliveries;
use App\Modules\Notifications\Enums\NotificationEvent;
use App\Modules\Notifications\Services\WeeklySummaries;
use App\Modules\Sites\Contracts\PublishedWebsites;
use App\Modules\Workspace\Contracts\WorkspaceDeletions;
use App\Modules\Workspace\Contracts\WorkspaceOwners;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Sends each workspace with a published website its weekly summary on Sunday at 9 in the
 * owner's time zone. Runs every hour; a run missed at 9 is made up until noon. The date is part
 * of the deliveries' key, so a week is never sent twice. A website nobody visited in four weeks
 * gets none until someone does.
 */
#[Signature('notifications:weekly-summary')]
#[Description('Send the weekly summaries that are due')]
class SendWeeklySummariesCommand extends Command
{
    private const int FROM_HOUR = 9;

    private const int UNTIL_HOUR = 12;

    public function handle(
        PublishedWebsites $websites,
        WorkspaceResolver $workspaces,
        WorkspaceOwners $owners,
        WorkspaceDeletions $deletions,
        CurrentWorkspace $current,
        WeeklySummaries $summaries,
        QueueDeliveries $deliveries,
    ): int {
        $now = CarbonImmutable::now();
        $sent = 0;
        $failed = 0;

        // It is Sunday morning somewhere only from Saturday to Sunday in UTC.
        if (! $now->utc()->isSaturday() && ! $now->utc()->isSunday()) {
            return self::SUCCESS;
        }

        foreach ($websites->workspaceIds() as $workspaceId) {
            $workspace = $workspaces->find($workspaceId);

            if ($workspace === null || $deletions->purgeAfter($workspaceId) !== null) {
                continue;
            }

            $local = $now->setTimezone($owners->ownerOf($workspaceId)->timezone ?? $workspace->timezone);

            if (! $local->isSunday() || $local->hour < self::FROM_HOUR || $local->hour >= self::UNTIL_HOUR) {
                continue;
            }

            try {
                $created = $current->runAs($workspace, static fn (): array => $summaries->hasSomethingToSay($now)
                    ? $deliveries->handle(NotificationEvent::WeeklySummary, $workspaceId, $local->toDateString())
                    : []);
                $sent += $created === [] ? 0 : 1;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            }
        }

        $this->info("Sent {$sent} weekly summary(ies), failed {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
