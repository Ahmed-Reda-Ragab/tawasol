<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Models\PlanDowngrade;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Platform\Contracts\AuditLog;
use App\Modules\Sites\Contracts\PublishedWebsites;
use App\Modules\Sites\DTOs\PublishedWebsite;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use App\Support\Tenancy\WorkspaceResolver;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Downgrades and expiry (P4-05, plan §9.3). When a workspace's plan drops below the number
 * of websites it has published, the owner chooses which stay published until enforce_at;
 * then the others are unpublished, keeping the chosen ones first and the most recently
 * published after them. Nothing is deleted: unpublished websites stay editable. Storage
 * over the new limit only blocks new uploads (Entitlements::remaining), and lead capture is
 * never limited.
 *
 * Only websites.published.max decides whether a plan drop is a downgrade here. Every method
 * but enforceDue() runs in the current workspace.
 */
final class Downgrades
{
    public const string LIMIT = 'websites.published.max';

    public function __construct(
        private readonly PlanCatalog $catalog,
        private readonly Entitlements $entitlements,
        private readonly PublishedWebsites $websites,
        private readonly CurrentWorkspace $current,
        private readonly WorkspaceResolver $workspaces,
        private readonly AuditLog $audit,
    ) {}

    /**
     * Whether going from one plan to the other lowers the published websites limit (null is unlimited).
     */
    public function lowers(string $from, string $to): bool
    {
        $before = $this->catalog->definition($from)['limits'][self::LIMIT] ?? null;
        $after = $this->catalog->definition($to)['limits'][self::LIMIT] ?? null;

        return $after !== null && ($before === null || $after < $before);
    }

    /**
     * Records that the plan drops (or dropped) from $from to $to, unless it does not lower the
     * limit. A pending downgrade to the same plan is kept as it is, so an expiry after a grace
     * period does not give the owner more days to choose.
     */
    public function schedule(?Subscription $subscription, string $from, string $to, CarbonInterface $takesEffectAt, CarbonInterface $enforceAt): ?PlanDowngrade
    {
        if (! $this->lowers($from, $to)) {
            return null;
        }

        $pending = $this->pending();

        if ($pending !== null && $pending->to_plan === $to) {
            return $pending;
        }

        $this->cancelPending();

        return PlanDowngrade::query()->create([
            'subscription_id' => $subscription?->id,
            'from_plan' => $from,
            'to_plan' => $to,
            'takes_effect_at' => $takesEffectAt,
            'enforce_at' => $enforceAt,
        ]);
    }

    /**
     * The plan rose again (a payment, a trial, staff): nothing will be unpublished.
     */
    public function cancelPending(): void
    {
        PlanDowngrade::query()->pending()->update(['canceled_at' => now(), 'updated_at' => now()]);
    }

    public function pending(): ?PlanDowngrade
    {
        return PlanDowngrade::query()->pending()->latest('created_at')->latest('id')->first();
    }

    /**
     * The pending downgrade that would unpublish websites, with the new limit and the
     * websites published now (most recent first); null when nothing would change.
     *
     * @return array{downgrade: PlanDowngrade, limit: int, websites: list<PublishedWebsite>}|null
     */
    public function choice(): ?array
    {
        $downgrade = $this->pending();

        if ($downgrade === null) {
            return null;
        }

        $limit = $this->catalog->definition($downgrade->to_plan)['limits'][self::LIMIT] ?? null;
        $websites = $this->websites->live();

        if ($limit === null || count($websites) <= $limit) {
            return null;
        }

        return ['downgrade' => $downgrade, 'limit' => $limit, 'websites' => $websites];
    }

    /**
     * Saves which websites stay published: published ones only, at most the new limit.
     *
     * @param  list<string>  $websiteIds
     *
     * @throws BillingActionRefused when more are chosen than the new plan allows
     */
    public function choose(PlanDowngrade $downgrade, array $websiteIds, ?int $actorId): void
    {
        $choice = $this->choice();

        if ($choice === null || $choice['downgrade']->isNot($downgrade)) {
            return;
        }

        $live = array_map(static fn (PublishedWebsite $website): string => $website->id, $choice['websites']);
        $kept = array_values(array_intersect(array_values(array_unique($websiteIds)), $live));

        if (count($kept) > $choice['limit']) {
            throw BillingActionRefused::tooManyWebsites();
        }

        DB::transaction(function () use ($downgrade, $kept, $actorId): void {
            $downgrade->forceFill(['keep_website_ids' => $kept, 'chosen_at' => now()])->save();

            $this->audit->record($actorId, 'downgrade.websites_chosen', AuditLog::WORKSPACE, $downgrade->workspace_id, [
                'downgrade_id' => $downgrade->id,
                'kept' => count($kept),
            ]);
        });
    }

    /**
     * Enforces every downgrade whose day has come, each in its own workspace.
     *
     * @return int how many websites went offline
     */
    public function enforceDue(): int
    {
        $unpublished = 0;

        $due = PlanDowngrade::withoutWorkspaceScope()
            ->whereNull('enforced_at')
            ->whereNull('canceled_at')
            ->where('enforce_at', '<=', now())
            ->orderBy('enforce_at')
            ->get();

        foreach ($due as $downgrade) {
            $workspace = $this->workspaces->find($downgrade->workspace_id);

            if ($workspace === null) {
                continue;
            }

            $unpublished += $this->current->runAs($workspace, fn (WorkspaceContext $workspace): int => $this->enforce($downgrade, $workspace));
        }

        return $unpublished;
    }

    /**
     * Unpublishes the websites over the plan the workspace is on now (which may be higher
     * again), keeping the owner's choice first, then the most recently published. Audited
     * when it unpublished something.
     */
    public function enforce(PlanDowngrade $downgrade, WorkspaceContext $workspace): int
    {
        return DB::transaction(function () use ($downgrade, $workspace): int {
            $locked = PlanDowngrade::query()->whereKey($downgrade->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->isPending()) {
                return 0;
            }

            $limit = $this->entitlements->for($workspace)->limit(self::LIMIT);
            $live = array_map(static fn (PublishedWebsite $website): string => $website->id, $this->websites->live());
            $offline = [];

            if ($limit !== null && count($live) > $limit) {
                $chosen = array_values(array_intersect($locked->keep_website_ids ?? [], $live));
                $keep = array_slice(array_values(array_unique([...$chosen, ...$live])), 0, $limit);
                $offline = array_values(array_diff($live, $keep));
            }

            $count = $this->websites->unpublish($offline);

            $locked->forceFill(['enforced_at' => now(), 'unpublished_count' => $count])->save();

            if ($count === 0) {
                return 0;
            }

            $this->audit->record(null, 'downgrade.enforced', AuditLog::WORKSPACE, $locked->workspace_id, [
                'downgrade_id' => $locked->id,
                'limit' => $limit,
                'unpublished' => $count,
                'chosen' => $locked->chosen_at !== null,
            ]);

            return $count;
        });
    }
}
