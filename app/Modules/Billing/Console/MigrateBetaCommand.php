<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Models\User;
use App\Modules\Billing\Enums\ReminderKind;
use App\Modules\Billing\Mail\FounderDiscountMail;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\FounderDiscounts;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\Reminders;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Workspace\Contracts\BetaWorkspaces;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceResolver;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Moves the private beta's workspaces to a paid plan when the beta ends (P4-14), with the
 * founder offer of config billing.founder_discount. A dry run unless --force: it lists what
 * it would do and changes nothing. Safe to run twice: a workspace that has its founder
 * discount already is skipped.
 *
 * The founder period starts when the beta plan ends (the end of the day config
 * beta.pro_until names, or now when that has passed). A workspace on a plan from a
 * subscription keeps it and gets the discount on it; any other gets a prepaid subscription
 * on the founder plan, free for first_period_days. Either way, every payment ordered in the
 * next `months` months has `percent` off. Each change is audited (SubscriptionLifecycle) and
 * the owner gets FounderDiscountMail once, in their language.
 */
#[Signature('billing:migrate-beta {--force : Apply the changes; without it, only list them}')]
#[Description('Move the beta workspaces to a paid plan with the founder discount (a dry run unless --force)')]
class MigrateBetaCommand extends Command
{
    public function handle(
        BetaWorkspaces $beta,
        WorkspaceResolver $workspaces,
        CurrentWorkspace $current,
        PlanCatalog $catalog,
        SubscriptionLifecycle $lifecycle,
        FounderDiscounts $discounts,
        Reminders $reminders,
    ): int {
        $force = (bool) $this->option('force');
        $plan = $catalog->find((string) config('billing.founder_discount.plan', 'pro'));
        $percent = (int) config('billing.founder_discount.percent', 0);
        $months = (int) config('billing.founder_discount.months', 0);
        $days = (int) config('billing.founder_discount.first_period_days', 0);

        if ($plan === null || $plan->prices()->doesntExist() || $percent < 1 || $percent > 99 || $months < 1 || $days < 0) {
            $this->error('config billing.founder_discount needs a paid plan, a percent from 1 to 99, at least 1 month and 0 or more days.');

            return self::FAILURE;
        }

        $betaEndsAt = $this->betaEndsAt();

        if ($betaEndsAt === null) {
            $this->warn('BETA_PRO_UNTIL is not a date: beta workspaces keep the beta plan for ever, so a migrated workspace would fall back to it after its founder period. Set it to the last day of the beta first.');

            if ($force) {
                return self::FAILURE;
            }
        }

        $startsAt = $betaEndsAt !== null && $betaEndsAt->isFuture() ? $betaEndsAt : CarbonImmutable::now();
        $freeUntil = $startsAt->addDays($days);
        $discountEndsAt = $startsAt->addMonthsNoOverflow($months);

        $this->info(sprintf(
            'Founder offer: the %s plan free until %s for workspaces without a paid plan, then %d%% off every payment ordered until %s.',
            $plan->key,
            $freeUntil->toDateString(),
            $percent,
            $discountEndsAt->toDateString(),
        ));

        $rows = [];
        $counts = ['migrated' => 0, 'skipped' => 0, 'failed' => 0];

        foreach ($beta->ids() as $workspaceId) {
            $workspace = $workspaces->find($workspaceId);

            if ($workspace === null) {
                continue;
            }

            $rows[] = $current->runAs($workspace, function () use ($workspace, $force, $plan, $percent, $discountEndsAt, $freeUntil, $lifecycle, $discounts, $reminders, $catalog, &$counts): array {
                if ($discounts->given()) {
                    $counts['skipped']++;

                    return [$workspace->name, $workspace->id, 'skipped: has its founder discount already'];
                }

                $subscription = Subscription::query()->current()->first();
                $keeps = $subscription !== null && $subscription->givesPlan();
                $action = $keeps
                    ? 'discount added to its '.($catalog->findById($subscription->plan_id)->key ?? 'current').' subscription'
                    : $plan->key.' free until '.$freeUntil->toDateString();

                if (! $force) {
                    $counts['migrated']++;

                    return [$workspace->name, $workspace->id, 'would get: '.$action];
                }

                try {
                    $this->migrate($workspace->timezone, $plan, $percent, $discountEndsAt, $freeUntil, $lifecycle, $reminders);
                } catch (Throwable $exception) {
                    report($exception);
                    $counts['failed']++;

                    return [$workspace->name, $workspace->id, 'FAILED: '.$exception->getMessage()];
                }

                $counts['migrated']++;

                return [$workspace->name, $workspace->id, $action];
            });
        }

        $this->table(['Workspace', 'Id', 'Change'], $rows);

        if (! $force) {
            $this->info(sprintf('Dry run: %d workspace(s) would be migrated, %d skipped. Nothing was changed; run it again with --force to apply.', $counts['migrated'], $counts['skipped']));

            return self::SUCCESS;
        }

        $this->info(sprintf('Migrated %d workspace(s), skipped %d, failed %d.', $counts['migrated'], $counts['skipped'], $counts['failed']));

        return $counts['failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function migrate(string $timezone, Plan $plan, int $percent, CarbonImmutable $discountEndsAt, CarbonImmutable $freeUntil, SubscriptionLifecycle $lifecycle, Reminders $reminders): void
    {
        $result = $lifecycle->grantFounderDiscount($plan, $percent, $discountEndsAt, $freeUntil, 'billing:migrate-beta');

        $reminders->sendOnce($result['subscription'], ReminderKind::FounderDiscount, 'founder', static fn (User $owner): FounderDiscountMail => new FounderDiscountMail(
            plan: $result['subscription']->plan->key,
            percent: $percent,
            discountEndsAt: $discountEndsAt,
            freeUntil: $result['started'] ? $freeUntil : null,
            timezone: $owner->timezone ?? $timezone,
        ));
    }

    /**
     * The end of the beta plan's last day (config beta.pro_until, app timezone), or null when unset or not a date.
     */
    private function betaEndsAt(): ?CarbonImmutable
    {
        $until = config('beta.pro_until');

        if (! is_string($until) || trim($until) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($until)->endOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
