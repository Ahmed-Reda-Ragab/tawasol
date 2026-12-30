<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PlanCredits;
use App\Modules\Billing\Models\PlanCredit;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Keeps the days in plan_credits and hands them to SubscriptionLifecycle::useCreditDays() as
 * soon as it takes them, all the waiting ones together. The rows are locked while they are
 * used, so two runs at once never use the same days twice.
 */
final class PlanCreditLedger implements PlanCredits
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly SubscriptionLifecycle $lifecycle,
        private readonly PlanCatalog $catalog,
    ) {}

    public function give(string $workspaceId, int $days, string $source, string $sourceKey): bool
    {
        $workspace = $this->workspaces->find($workspaceId);

        if ($workspace === null || $days < 1) {
            return false;
        }

        return $this->current->runAs($workspace, function () use ($days, $source, $sourceKey): bool {
            $credit = PlanCredit::query()->createOrFirst(['source' => $source, 'source_key' => $sourceKey], ['days' => $days]);

            if ($credit->applied_at === null) {
                $this->useWaiting();
            }

            return $credit->refresh()->applied_at !== null;
        });
    }

    public function keptDays(string $workspaceId): int
    {
        return (int) PlanCredit::withoutWorkspaceScope()->where('workspace_id', $workspaceId)->whereNull('applied_at')->sum('days');
    }

    /**
     * Uses the days waiting in every workspace that can take them now (the daily billing run).
     *
     * @return array{used: int, failed: int} how many workspaces started using theirs, and how many failed
     */
    public function useWaitingEverywhere(): array
    {
        $result = ['used' => 0, 'failed' => 0];
        $ids = PlanCredit::withoutWorkspaceScope()->whereNull('applied_at')->distinct()->orderBy('workspace_id')->pluck('workspace_id');

        foreach ($ids as $workspaceId) {
            $workspace = $this->workspaces->find((string) $workspaceId);

            if ($workspace === null) {
                continue;
            }

            try {
                $result['used'] += $this->current->runAs($workspace, fn (): bool => $this->useWaiting()) ? 1 : 0;
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
            }
        }

        return $result;
    }

    /**
     * Uses the current workspace's waiting days, if its subscription can take them.
     */
    private function useWaiting(): bool
    {
        $plan = $this->catalog->find((string) config('billing.credit_plan', 'pro'));

        if ($plan === null) {
            return false;
        }

        return DB::transaction(function () use ($plan): bool {
            $credits = PlanCredit::query()->whereNull('applied_at')->lockForUpdate()->get();

            if ($credits->isEmpty() || $this->lifecycle->useCreditDays($plan, (int) $credits->sum('days')) === null) {
                return false;
            }

            PlanCredit::query()->whereKey($credits->modelKeys())->update(['applied_at' => now()]);

            return true;
        });
    }
}
