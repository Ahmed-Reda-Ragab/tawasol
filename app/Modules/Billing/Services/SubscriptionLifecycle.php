<?php

declare(strict_types=1);

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\ReminderKind;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionExpired;
use App\Modules\Billing\Events\SubscriptionStarted;
use App\Modules\Billing\Events\WorkspacePlanChanged;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Exceptions\IllegalTransition;
use App\Modules\Billing\Gateways\Gateways;
use App\Modules\Billing\Mail\GraceStartedMail;
use App\Modules\Billing\Mail\PeriodEndingMail;
use App\Modules\Billing\Mail\SubscriptionExpiredMail;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Platform\Contracts\AuditLog;
use App\Support\Tenancy\CurrentWorkspace;
use App\Support\Tenancy\WorkspaceContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\DB;

/**
 * Every change to a subscription goes through here (S16-02), inside the subscription's
 * workspace. Status moves are checked against SubscriptionStatus::next() and refused
 * otherwise (IllegalTransition), and each one writes an audit row (AuditLog, subject the
 * workspace). When the plan the workspace is on changes, WorkspacePlanChanged follows, and a
 * drop below its published websites starts a downgrade (Downgrades).
 *
 * - Trial: one Pro trial per workspace (config billing.trial), with no payment; never while a
 *   subscription gives a plan, nor on the beta plan. It expires without a grace period.
 * - Prepaid: paying for N months extends an active subscription from its current end, else
 *   starts the period now. At the end: grace for config billing.grace_days, then expired.
 * - Recurring: the gateway renews it (a payment); a failed renewal makes it past_due; after
 *   config billing.past_due_days, or when the gateway gives up, grace; then expired.
 * - Credit days (invited colleagues): added to a trial or prepaid period on the same plan, or a
 *   prepaid period of their own; else they wait (useCreditDays).
 * - Cancel: canceled, usable until the end of the period, then expired; a recurring one is
 *   canceled at the gateway too.
 * - A payment for another plan or billing mode starts a new subscription and ends the old one.
 *
 * advance() moves a subscription whose dates have passed, as many steps as needed, and is
 * safe to run twice; sendPeriodReminders() sends the prepaid reminders once each.
 */
final class SubscriptionLifecycle
{
    public function __construct(
        private readonly CurrentWorkspace $current,
        private readonly EffectivePlans $plans,
        private readonly PlanCatalog $catalog,
        private readonly Downgrades $downgrades,
        private readonly Reminders $reminders,
        private readonly Entitlements $entitlements,
        private readonly AuditLog $audit,
        private readonly Gateways $gateways,
        private readonly FounderDiscounts $founderDiscounts,
        private readonly Repository $config,
    ) {}

    /**
     * Starts the free trial of the current workspace.
     *
     * @param  bool  $evenIfUsed  staff may give a workspace a second trial
     *
     * @throws BillingActionRefused when a subscription gives a plan, the trial was used, or the workspace is on the beta plan
     */
    public function startTrial(?int $actorId = null, ?string $reason = null, bool $evenIfUsed = false): Subscription
    {
        $workspace = $this->current->require();
        $plan = $this->catalog->find((string) $this->config->get('billing.trial.plan', 'pro')) ?? throw BillingActionRefused::notForSale();

        return DB::transaction(fn (): Subscription => $this->watchingPlan($workspace, null, function () use ($workspace, $plan, $actorId, $reason, $evenIfUsed): Subscription {
            $current = Subscription::query()->current()->lockForUpdate()->first();

            if ($current !== null && $current->givesPlan()) {
                throw BillingActionRefused::alreadySubscribed();
            }

            if (! $evenIfUsed && Subscription::query()->whereNotNull('trial_ends_at')->exists()) {
                throw BillingActionRefused::trialUsed();
            }

            if (! $evenIfUsed && $this->plans->onBetaPlan($workspace)) {
                throw BillingActionRefused::trialOnBeta();
            }

            if ($current !== null) {
                $this->endWithoutPlan($current, $actorId);
            }

            $now = CarbonImmutable::now();
            $endsAt = $now->addDays(max(1, (int) $this->config->get('billing.trial.days', 14)));

            $subscription = Subscription::query()->create([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Trialing,
                'billing_mode' => BillingMode::Prepaid,
                'trial_ends_at' => $endsAt,
                'current_period_start' => $now,
                'current_period_end' => $endsAt,
            ]);

            $this->record($actorId, 'subscription.trial_started', $subscription, ['ends_at' => $endsAt->toIso8601ZuluString()], $reason);
            $this->downgrades->cancelPending();

            SubscriptionStarted::dispatch($subscription->workspace_id, $subscription->id, $plan->key, SubscriptionStatus::Trialing->value);

            return $subscription;
        }));
    }

    /**
     * Gives the current workspace the plan for the months paid (or granted by staff): a
     * renewal of the running subscription when it is on the same plan and billing mode,
     * else a new subscription that ends the old one.
     *
     * @param  string  $action  what the audit row calls the start of a new subscription
     */
    public function applyPeriod(
        Plan $plan,
        int $months,
        BillingMode $mode,
        ?string $currency = null,
        ?string $gateway = null,
        ?string $gatewaySubscriptionRef = null,
        ?int $actorId = null,
        ?string $reason = null,
        string $action = 'subscription.started',
    ): Subscription {
        $workspace = $this->current->require();

        return DB::transaction(fn (): Subscription => $this->watchingPlan($workspace, null, function () use ($plan, $months, $mode, $currency, $gateway, $gatewaySubscriptionRef, $actorId, $reason, $action): Subscription {
            $current = Subscription::query()->current()->lockForUpdate()->first();
            $now = CarbonImmutable::now();
            $renewable = [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue, SubscriptionStatus::Grace];

            if ($current !== null && $current->plan_id === $plan->id && $current->billing_mode === $mode && in_array($current->status, $renewable, true)) {
                $this->renew($current, $months, $currency, $gateway, $gatewaySubscriptionRef, $actorId, $reason, $now);
                $this->downgrades->cancelPending();

                return $current;
            }

            if ($current !== null) {
                $this->replace($current, $actorId, $reason);
            }

            $subscription = Subscription::query()->create([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_mode' => $mode,
                'period_months' => $months,
                'currency' => $currency,
                'current_period_start' => $now,
                'current_period_end' => $now->addMonthsNoOverflow($months),
                'gateway' => $gateway,
                'gateway_subscription_ref' => $gatewaySubscriptionRef,
            ]);

            $this->record($actorId, $action, $subscription, ['months' => $months, 'mode' => $mode->value], $reason);
            $this->downgrades->cancelPending();

            SubscriptionStarted::dispatch($subscription->workspace_id, $subscription->id, $plan->key, SubscriptionStatus::Active->value);

            return $subscription;
        }));
    }

    /**
     * Gives the current workspace, a beta workspace, its founder offer (billing:migrate-beta,
     * P4-14). When a subscription gives it a plan, the discount is added to that one; else a
     * prepaid subscription on $plan starts, free until $periodEndsAt (then the usual reminders,
     * grace and expiry). Either way StartCheckout takes $percent off every payment ordered
     * until $discountEndsAt.
     *
     * @return array{subscription: Subscription, started: bool}
     */
    public function grantFounderDiscount(Plan $plan, int $percent, CarbonImmutable $discountEndsAt, CarbonImmutable $periodEndsAt, ?string $reason = null): array
    {
        $workspace = $this->current->require();

        return DB::transaction(fn (): array => $this->watchingPlan($workspace, null, function () use ($plan, $percent, $discountEndsAt, $periodEndsAt, $reason): array {
            $current = Subscription::query()->current()->lockForUpdate()->first();
            $discount = ['discount_percent' => $percent, 'discount_ends_at' => $discountEndsAt];
            $meta = ['percent' => $percent, 'discount_ends_at' => $discountEndsAt->toIso8601ZuluString()];

            if ($current !== null && $current->givesPlan()) {
                $current->forceFill($discount)->save();
                $this->record(null, 'subscription.founder_discount', $current, $meta, $reason);

                return ['subscription' => $current, 'started' => false];
            }

            if ($current !== null) {
                $this->endWithoutPlan($current, null);
            }

            $subscription = Subscription::query()->create([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_mode' => BillingMode::Prepaid,
                'current_period_start' => CarbonImmutable::now(),
                'current_period_end' => $periodEndsAt,
            ]);
            $subscription->forceFill($discount)->save();

            $this->record(null, 'subscription.founder_started', $subscription, [...$meta, 'ends_at' => $periodEndsAt->toIso8601ZuluString()], $reason);
            $this->downgrades->cancelPending();

            SubscriptionStarted::dispatch($subscription->workspace_id, $subscription->id, $plan->key, SubscriptionStatus::Active->value);

            return ['subscription' => $subscription, 'started' => true];
        }));
    }

    /**
     * Gives the current workspace free days on the plan (PlanCreditLedger). They are added to
     * the end of a trial or a prepaid subscription on the same plan, or start a prepaid one when
     * no subscription gives a plan. Null, changing nothing, when they have to wait: another
     * plan, a recurring, late or canceled subscription, or a beta workspace that has not had
     * its founder offer yet, which must come first (billing:migrate-beta).
     */
    public function useCreditDays(Plan $plan, int $days): ?Subscription
    {
        $workspace = $this->current->require();

        return DB::transaction(fn (): ?Subscription => $this->watchingPlan($workspace, null, function () use ($workspace, $plan, $days): ?Subscription {
            $current = Subscription::query()->current()->lockForUpdate()->first();
            $now = CarbonImmutable::now();

            if ($current !== null && $current->givesPlan()) {
                return $current->plan_id === $plan->id && $current->isPrepaid() && $this->addDays($current, $days, $now) ? $current : null;
            }

            if ($this->plans->onBetaPlan($workspace) || ($workspace->beta && ! $this->founderDiscounts->given())) {
                return null;
            }

            if ($current !== null) {
                $this->endWithoutPlan($current, null);
            }

            $endsAt = $now->addDays($days);
            $subscription = Subscription::query()->create([
                'plan_id' => $plan->id,
                'status' => SubscriptionStatus::Active,
                'billing_mode' => BillingMode::Prepaid,
                'current_period_start' => $now,
                'current_period_end' => $endsAt,
            ]);

            $this->record(null, 'subscription.credit_started', $subscription, ['days' => $days, 'ends_at' => $endsAt->toIso8601ZuluString()]);
            $this->downgrades->cancelPending();

            SubscriptionStarted::dispatch($subscription->workspace_id, $subscription->id, $plan->key, SubscriptionStatus::Active->value);

            return $subscription;
        }));
    }

    /**
     * The owner cancels: the subscription stays usable until the end of its period, then
     * expires; a recurring one is canceled at the gateway so it is not charged again.
     *
     * @throws BillingActionRefused when it is not a running paid subscription
     */
    public function cancel(Subscription $subscription, ?int $actorId = null, ?string $reason = null): void
    {
        if (! $subscription->isCancelable()) {
            throw BillingActionRefused::notCancelable();
        }

        $workspace = $this->current->require();

        DB::transaction(function () use ($workspace, $subscription, $actorId, $reason): void {
            $this->watchingPlan($workspace, $subscription, function () use ($subscription, $actorId, $reason): void {
                $this->move($subscription, SubscriptionStatus::Canceled, [
                    'cancel_at_period_end' => true,
                    'canceled_at' => now(),
                ], $actorId, $reason);

                if ($subscription->isRecurring() && $subscription->gateway !== null) {
                    $this->gateways->get($subscription->gateway)->cancel($subscription);
                }
            });

            $this->advance($subscription);
        });
    }

    /**
     * The gateway could not charge a recurring renewal; it will retry.
     */
    public function renewalFailed(Subscription $subscription): void
    {
        if ($subscription->status !== SubscriptionStatus::Active) {
            return;
        }

        DB::transaction(fn () => $this->move($subscription, SubscriptionStatus::PastDue, ['past_due_since' => now()], null));
    }

    /**
     * The gateway gave up on a recurring subscription, or it was canceled on the gateway's side.
     */
    public function gatewayEnded(Subscription $subscription): void
    {
        if (! in_array($subscription->status, [SubscriptionStatus::Active, SubscriptionStatus::PastDue], true)) {
            return;
        }

        DB::transaction(fn () => $this->enterGrace($subscription, CarbonImmutable::now()->addDays($this->graceDays()), null));
    }

    /**
     * Moves a subscription whose dates have passed, as far as they allow (a run that comes
     * late can go from active to grace to expired). Running it again changes nothing.
     *
     * @return int how many moves were made
     */
    public function advance(Subscription $subscription, ?CarbonInterface $now = null): int
    {
        $now = CarbonImmutable::instance($now ?? now());
        $moves = 0;

        while ($moves < 5 && $this->step($subscription, $now)) {
            $moves++;
        }

        return $moves;
    }

    /**
     * Reminds the owner of a prepaid period that ends soon, once for each of config
     * billing.reminder_days (the closest one only, when several have passed).
     */
    public function sendPeriodReminders(Subscription $subscription, ?CarbonInterface $now = null): bool
    {
        $now = CarbonImmutable::instance($now ?? now());
        $end = $subscription->current_period_end;

        if ($subscription->status !== SubscriptionStatus::Active || ! $subscription->isPrepaid() || $subscription->ended_at !== null || $end === null || $end->lessThanOrEqualTo($now)) {
            return false;
        }

        $days = collect((array) $this->config->get('billing.reminder_days', [7, 1]))
            ->map(static fn (mixed $day): int => (int) $day)
            ->filter(static fn (int $day): bool => $day > 0 && $end->copy()->subDays($day)->lessThanOrEqualTo($now))
            ->sort()
            ->first();

        if ($days === null) {
            return false;
        }

        $endsAt = $end->toImmutable();
        $key = $days.'d:'.$endsAt->toIso8601ZuluString();

        return $this->reminders->sendOnce($subscription, ReminderKind::PeriodEnding, $key, fn ($owner): PeriodEndingMail => new PeriodEndingMail(
            plan: $this->planKey($subscription),
            endsAt: $endsAt,
            days: $days,
            graceDays: $this->graceDays(),
            timezone: $owner->timezone ?? $this->current->require()->timezone,
        ));
    }

    private function step(Subscription $subscription, CarbonImmutable $now): bool
    {
        if ($subscription->ended_at !== null) {
            return false;
        }

        $end = $subscription->current_period_end?->toImmutable();

        return match ($subscription->status) {
            SubscriptionStatus::Trialing => $subscription->trial_ends_at !== null && $subscription->trial_ends_at->lessThanOrEqualTo($now)
                && $this->changed(fn () => $this->expire($subscription, null)),
            SubscriptionStatus::Active => $end !== null && $end->lessThanOrEqualTo($now) && $this->changed(fn () => $subscription->isPrepaid()
                ? $this->enterGrace($subscription, $end->addDays($this->graceDays()), null)
                : $this->move($subscription, SubscriptionStatus::PastDue, ['past_due_since' => $end], null)),
            SubscriptionStatus::PastDue => $this->pastDueUntil($subscription)?->lessThanOrEqualTo($now) === true
                && $this->changed(fn () => $this->enterGrace($subscription, $this->pastDueUntil($subscription)->addDays($this->graceDays()), null)),
            SubscriptionStatus::Grace => ($subscription->grace_ends_at === null || $subscription->grace_ends_at->lessThanOrEqualTo($now))
                && $this->changed(fn () => $this->expire($subscription, null)),
            SubscriptionStatus::Canceled => ($end === null || $end->lessThanOrEqualTo($now))
                && $this->changed(fn () => $this->expire($subscription, null)),
            SubscriptionStatus::Expired => $this->changed(fn () => $subscription->forceFill(['ended_at' => $now])->save()),
        };
    }

    /**
     * @param  Closure(): mixed  $change
     */
    private function changed(Closure $change): bool
    {
        DB::transaction(function () use ($change): void {
            $change();
        });

        return true;
    }

    private function pastDueUntil(Subscription $subscription): ?CarbonImmutable
    {
        return $subscription->past_due_since?->toImmutable()->addDays(max(0, (int) $this->config->get('billing.past_due_days', 7)));
    }

    /**
     * Moves the end of a running trial or prepaid period, or brings back one in its grace period.
     */
    private function addDays(Subscription $subscription, int $days, CarbonImmutable $now): bool
    {
        if ($subscription->status === SubscriptionStatus::Grace) {
            $this->move($subscription, SubscriptionStatus::Active, ['current_period_start' => $now, 'current_period_end' => $now->addDays($days), 'grace_ends_at' => null], null, null, ['credit_days' => $days]);
            $this->downgrades->cancelPending();

            return true;
        }

        $end = $subscription->current_period_end?->toImmutable();

        if ($end === null || ! in_array($subscription->status, [SubscriptionStatus::Trialing, SubscriptionStatus::Active], true)) {
            return false;
        }

        $endsAt = ($end->isAfter($now) ? $end : $now)->addDays($days);
        $subscription->forceFill([
            'current_period_end' => $endsAt,
            ...($subscription->isTrial() ? ['trial_ends_at' => $endsAt] : []),
        ])->save();

        $this->record(null, 'subscription.credit_added', $subscription, ['days' => $days, 'ends_at' => $endsAt->toIso8601ZuluString()]);

        return true;
    }

    private function renew(Subscription $subscription, int $months, ?string $currency, ?string $gateway, ?string $gatewaySubscriptionRef, ?int $actorId, ?string $reason, CarbonImmutable $now): void
    {
        $wasActive = $subscription->status === SubscriptionStatus::Active;
        $start = $wasActive && $subscription->current_period_end !== null ? $subscription->current_period_end->toImmutable() : $now;
        $end = $start->addMonthsNoOverflow($months);
        $changes = [
            'period_months' => $months,
            'currency' => $currency ?? $subscription->currency,
            'current_period_end' => $end,
            'past_due_since' => null,
            'grace_ends_at' => null,
            'gateway' => $gateway ?? $subscription->gateway,
            'gateway_subscription_ref' => $gatewaySubscriptionRef ?? $subscription->gateway_subscription_ref,
        ];

        if ($wasActive) {
            $subscription->forceFill($changes)->save();
            $this->record($actorId, 'subscription.renewed', $subscription, ['months' => $months, 'ends_at' => $end->toIso8601ZuluString()], $reason);

            return;
        }

        $this->move($subscription, SubscriptionStatus::Active, [...$changes, 'current_period_start' => $now], $actorId, $reason, ['months' => $months]);
    }

    /**
     * Ends the current subscription because a new one takes its place; a recurring one is
     * canceled at its gateway so it is not charged again.
     */
    private function replace(Subscription $subscription, ?int $actorId, ?string $reason): void
    {
        if ($subscription->isRecurring() && $subscription->gateway !== null && $subscription->givesPlan() && $this->gateways->has($subscription->gateway)) {
            $this->gateways->get($subscription->gateway)->cancel($subscription);
        }

        if ($subscription->status->canBecome(SubscriptionStatus::Canceled)) {
            $this->move($subscription, SubscriptionStatus::Canceled, ['canceled_at' => now(), 'ended_at' => now(), 'cancel_at_period_end' => false], $actorId, $reason, ['replaced' => true]);

            return;
        }

        $this->endWithoutPlan($subscription, $actorId);
    }

    /**
     * Ends a current subscription that no longer gives a plan (canceled past its period).
     */
    private function endWithoutPlan(Subscription $subscription, ?int $actorId): void
    {
        if ($subscription->status->canBecome(SubscriptionStatus::Expired)) {
            $this->move($subscription, SubscriptionStatus::Expired, ['ended_at' => now()], $actorId);

            return;
        }

        $subscription->forceFill(['ended_at' => now()])->save();
    }

    private function enterGrace(Subscription $subscription, CarbonImmutable $graceEndsAt, ?int $actorId): void
    {
        $this->move($subscription, SubscriptionStatus::Grace, ['grace_ends_at' => $graceEndsAt], $actorId);

        $workspace = $this->current->require();
        $plan = $this->planKey($subscription);
        $fallback = $this->plans->fallbackFor($workspace);
        $this->downgrades->schedule($subscription, $plan, $fallback, $graceEndsAt, $graceEndsAt);

        $limit = $this->catalog->definition($fallback)['limits'][Downgrades::LIMIT] ?? null;
        $over = $limit === null ? 0 : max(0, $this->entitlements->for($workspace)->used(Downgrades::LIMIT) - $limit);

        $this->reminders->sendOnce($subscription, ReminderKind::GraceStarted, $graceEndsAt->toIso8601ZuluString(), static fn ($owner): GraceStartedMail => new GraceStartedMail(
            plan: $plan,
            fallbackPlan: $fallback,
            graceEndsAt: $graceEndsAt,
            websitesOverLimit: $over,
            timezone: $owner->timezone ?? $workspace->timezone,
        ));
    }

    private function expire(Subscription $subscription, ?int $actorId): void
    {
        $workspace = $this->current->require();
        $wasTrial = $subscription->status === SubscriptionStatus::Trialing;

        $this->watchingPlan($workspace, $subscription, function () use ($subscription, $actorId): void {
            $this->move($subscription, SubscriptionStatus::Expired, ['ended_at' => now()], $actorId);
        }, $this->planKey($subscription));

        $plan = $this->planKey($subscription);
        $fallback = $this->plans->fallbackFor($workspace);

        SubscriptionExpired::dispatch($subscription->workspace_id, $subscription->id, $plan);

        $this->reminders->sendOnce($subscription, ReminderKind::Expired, $subscription->id, static fn (): SubscriptionExpiredMail => new SubscriptionExpiredMail(
            plan: $plan,
            fallbackPlan: $fallback,
            wasTrial: $wasTrial,
        ));
    }

    /**
     * Changes the status after checking the move is allowed, and audits it.
     *
     * @param  array<string, mixed>  $changes
     * @param  array<string, scalar|null>  $meta
     *
     * @throws IllegalTransition
     */
    private function move(Subscription $subscription, SubscriptionStatus $to, array $changes, ?int $actorId, ?string $reason = null, array $meta = []): void
    {
        $from = $subscription->status;

        if (! $from->canBecome($to)) {
            throw IllegalTransition::between($from, $to);
        }

        $subscription->forceFill([...$changes, 'status' => $to])->save();

        $this->record($actorId, 'subscription.'.$to->value, $subscription, ['from' => $from->value, ...$meta], $reason);
    }

    /**
     * Runs a change and, when the plan the workspace is on is different afterwards, says so
     * (WorkspacePlanChanged) and starts a downgrade when the new plan has fewer published
     * websites (enforced after config billing.downgrade_days, unless one is pending already).
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @param  string|null  $before  the plan the change takes away, when it is not the one in force (a
     *                               canceled period already over still ends its plan when it expires)
     * @return TResult
     */
    private function watchingPlan(WorkspaceContext $workspace, ?Subscription $subscription, Closure $change, ?string $before = null): mixed
    {
        $before ??= $this->plans->keyFor($workspace);
        $result = $change();
        $after = $this->plans->keyFor($workspace);

        if ($before !== $after) {
            $now = CarbonImmutable::now();
            $this->downgrades->schedule($subscription, $before, $after, $now, $now->addDays(max(0, (int) $this->config->get('billing.downgrade_days', 7))));

            WorkspacePlanChanged::dispatch($workspace->id, $before, $after);
        }

        return $result;
    }

    /**
     * @param  array<string, scalar|null>  $meta
     */
    private function record(?int $actorId, string $action, Subscription $subscription, array $meta = [], ?string $reason = null): void
    {
        $this->audit->record($actorId, $action, AuditLog::WORKSPACE, $subscription->workspace_id, [
            'subscription_id' => $subscription->id,
            'plan' => $this->planKey($subscription),
            ...$meta,
        ], $reason);
    }

    private function planKey(Subscription $subscription): string
    {
        return $this->catalog->findById($subscription->plan_id)->key ?? $subscription->plan->key;
    }

    private function graceDays(): int
    {
        return max(0, (int) $this->config->get('billing.grace_days', 7));
    }
}
