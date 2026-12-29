<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Events\SubscriptionExpired;
use App\Modules\Billing\Events\SubscriptionStarted;
use App\Modules\Billing\Events\WorkspacePlanChanged;
use App\Modules\Billing\Exceptions\BillingActionRefused;
use App\Modules\Billing\Mail\GraceStartedMail;
use App\Modules\Billing\Mail\PeriodEndingMail;
use App\Modules\Billing\Mail\SubscriptionExpiredMail;
use App\Modules\Billing\Models\BillingReminder;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Workspace\Models\Workspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
    Carbon::setTestNow('2027-03-01 10:00:00');
});

function lifecyclePlan(string $key): Plan
{
    return Plan::query()->where('key', $key)->sole();
}

function lifecycleCurrent(): ?Subscription
{
    return Subscription::query()->current()->first();
}

function lifecyclePlanKey(Workspace $workspace): string
{
    return app(Entitlements::class)->for($workspace->toContext())->plan;
}

/**
 * The audit actions written for the workspace, oldest first.
 *
 * @return list<string>
 */
function lifecycleAudit(Workspace $workspace): array
{
    return AdminAuditLog::query()->where('subject_id', $workspace->id)->orderBy('id')->pluck('action')->all();
}

it('allows only the moves of the state machine', function (SubscriptionStatus $from, array $allowed): void {
    foreach (SubscriptionStatus::cases() as $to) {
        expect($from->canBecome($to))->toBe(in_array($to, $allowed, true), "{$from->value} → {$to->value}");
    }
})->with([
    'trialing' => [SubscriptionStatus::Trialing, [SubscriptionStatus::Active, SubscriptionStatus::Expired, SubscriptionStatus::Canceled]],
    'active' => [SubscriptionStatus::Active, [SubscriptionStatus::PastDue, SubscriptionStatus::Grace, SubscriptionStatus::Canceled]],
    'past due' => [SubscriptionStatus::PastDue, [SubscriptionStatus::Active, SubscriptionStatus::Grace, SubscriptionStatus::Canceled]],
    'grace' => [SubscriptionStatus::Grace, [SubscriptionStatus::Active, SubscriptionStatus::Expired, SubscriptionStatus::Canceled]],
    'canceled' => [SubscriptionStatus::Canceled, [SubscriptionStatus::Expired]],
    'expired' => [SubscriptionStatus::Expired, []],
]);

it('starts the 14-day Pro trial once, audited, and gives Pro meanwhile', function (): void {
    Event::fake([SubscriptionStarted::class, WorkspacePlanChanged::class]);
    $workspace = enterWorkspace();

    $trial = app(SubscriptionLifecycle::class)->startTrial((int) $workspace->owner->id);

    expect($trial->status)->toBe(SubscriptionStatus::Trialing)
        ->and($trial->trial_ends_at?->toDateTimeString())->toBe('2027-03-15 10:00:00')
        ->and(lifecyclePlanKey($workspace))->toBe('pro')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.trial_started']);
    Event::assertDispatched(SubscriptionStarted::class, fn (SubscriptionStarted $event): bool => $event->plan === 'pro' && $event->status === 'trialing');
    Event::assertDispatched(WorkspacePlanChanged::class, fn (WorkspacePlanChanged $event): bool => $event->fromPlan === 'free' && $event->toPlan === 'pro');

    expect(fn () => app(SubscriptionLifecycle::class)->startTrial())->toThrow(BillingActionRefused::class);
});

it('refuses a second trial after the first one ended', function (): void {
    $workspace = enterWorkspace();
    app(SubscriptionLifecycle::class)->startTrial();
    Carbon::setTestNow('2027-03-16 10:00:00');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(lifecycleCurrent())->toBeNull()
        ->and(lifecyclePlanKey($workspace))->toBe('free');

    try {
        app(SubscriptionLifecycle::class)->startTrial();
        $this->fail('A second trial started.');
    } catch (BillingActionRefused $refused) {
        expect($refused->reason)->toBe('trial_used');
    }
});

it('refuses the trial to a beta workspace on the beta plan, and while a plan is paid', function (): void {
    enterWorkspace(Workspace::factory()->beta()->create());

    expect(fn () => app(SubscriptionLifecycle::class)->startTrial())->toThrow(fn (BillingActionRefused $refused) => expect($refused->reason)->toBe('trial_on_beta'));

    enterWorkspace();
    Subscription::factory()->create();

    expect(fn () => app(SubscriptionLifecycle::class)->startTrial())->toThrow(fn (BillingActionRefused $refused) => expect($refused->reason)->toBe('already_subscribed'));
});

it('lets staff give a second trial', function (): void {
    $workspace = enterWorkspace();
    Subscription::factory()->trialing()->expired()->create();

    $trial = app(SubscriptionLifecycle::class)->startTrial(null, 'Asked during onboarding call', evenIfUsed: true);

    expect($trial->status)->toBe(SubscriptionStatus::Trialing)
        ->and(lifecyclePlanKey($workspace))->toBe('pro');
});

it('expires the trial without a grace period and emails the owner once', function (): void {
    Event::fake([SubscriptionExpired::class]);
    $workspace = enterWorkspace();
    $trial = app(SubscriptionLifecycle::class)->startTrial();
    Carbon::setTestNow('2027-03-15 10:00:01');

    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();

    expect($trial->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and($trial->ended_at)->not->toBeNull()
        ->and(lifecyclePlanKey($workspace))->toBe('free')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.trial_started', 'subscription.expired']);
    Event::assertDispatchedTimes(SubscriptionExpired::class, 1);
    Mail::assertQueued(SubscriptionExpiredMail::class, fn (SubscriptionExpiredMail $mail): bool => $mail->wasTrial && $mail->hasTo($workspace->owner->email));
    Mail::assertQueuedCount(1);
});

it('starts a prepaid period on payment, and a second payment extends it from its end', function (): void {
    $workspace = enterWorkspace();
    $lifecycle = app(SubscriptionLifecycle::class);

    $first = $lifecycle->applyPeriod(lifecyclePlan('pro'), 1, BillingMode::Prepaid, 'EGP', 'manual');
    Carbon::setTestNow('2027-03-10 10:00:00');
    $second = $lifecycle->applyPeriod(lifecyclePlan('pro'), 3, BillingMode::Prepaid, 'EGP', 'manual');

    expect($second->id)->toBe($first->id)
        ->and($second->status)->toBe(SubscriptionStatus::Active)
        ->and($second->current_period_end?->toDateTimeString())->toBe('2027-07-01 10:00:00')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.started', 'subscription.renewed']);
});

it('moves a prepaid period through grace to expired, safe to run twice, emailing each step once', function (): void {
    Event::fake([SubscriptionExpired::class]);
    $workspace = enterWorkspace();
    $subscription = app(SubscriptionLifecycle::class)->applyPeriod(lifecyclePlan('pro'), 1, BillingMode::Prepaid, 'EGP', 'manual');

    Carbon::setTestNow('2027-04-01 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Grace)
        ->and($subscription->grace_ends_at?->toDateTimeString())->toBe('2027-04-08 10:00:00')
        ->and(lifecyclePlanKey($workspace))->toBe('pro');
    Mail::assertQueuedCount(1);
    Mail::assertQueued(GraceStartedMail::class, fn (GraceStartedMail $mail): bool => $mail->fallbackPlan === 'free');

    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and(lifecyclePlanKey($workspace))->toBe('free')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.started', 'subscription.grace', 'subscription.expired']);
    Event::assertDispatchedTimes(SubscriptionExpired::class, 1);
    Mail::assertQueued(SubscriptionExpiredMail::class, fn (SubscriptionExpiredMail $mail): bool => ! $mail->wasTrial);
    Mail::assertQueuedCount(2);
});

it('catches up several steps when the daily run comes late', function (): void {
    enterWorkspace();
    $subscription = app(SubscriptionLifecycle::class)->applyPeriod(lifecyclePlan('pro'), 1, BillingMode::Prepaid, 'EGP', 'manual');
    Carbon::setTestNow('2027-05-01 10:00:00');

    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired);
});

it('renews from the grace period, back to active with a new period', function (): void {
    $workspace = enterWorkspace();
    $subscription = Subscription::factory()->grace()->create();

    app(SubscriptionLifecycle::class)->applyPeriod(lifecyclePlan('pro'), 1, BillingMode::Prepaid, 'EGP', 'manual');

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->grace_ends_at)->toBeNull()
        ->and($subscription->current_period_end?->toDateTimeString())->toBe('2027-04-01 10:00:00')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.active']);
});

it('reminds the owner of a prepaid period 7 days and 1 day before its end, each once', function (): void {
    $workspace = enterWorkspace();
    app(SubscriptionLifecycle::class)->applyPeriod(lifecyclePlan('pro'), 1, BillingMode::Prepaid, 'EGP', 'manual');

    Carbon::setTestNow('2027-03-20 10:00:00');
    $this->artisan('billing:advance')->assertSuccessful();
    Mail::assertNothingQueued();

    Carbon::setTestNow('2027-03-25 10:00:00');
    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();
    Mail::assertQueued(PeriodEndingMail::class, fn (PeriodEndingMail $mail): bool => $mail->days === 7 && $mail->hasTo($workspace->owner->email));
    Mail::assertQueuedCount(1);

    Carbon::setTestNow('2027-03-31 12:00:00');
    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();
    Mail::assertQueued(PeriodEndingMail::class, fn (PeriodEndingMail $mail): bool => $mail->days === 1);
    Mail::assertQueuedCount(2);

    expect(BillingReminder::query()->count())->toBe(2);
});

it('sends no period reminder for a recurring subscription the gateway renews', function (): void {
    enterWorkspace();
    Subscription::factory()->recurring()->create(['current_period_end' => now()->addDays(3)]);

    $this->artisan('billing:advance')->assertSuccessful();

    Mail::assertNothingQueued();
});

it('puts a recurring subscription past due when its renewal fails, then grace after 7 days, then expired', function (): void {
    $workspace = enterWorkspace();
    $subscription = Subscription::factory()->recurring()->create(['current_period_end' => now()->addDay()]);

    Carbon::setTestNow('2027-03-02 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::PastDue)
        ->and(lifecyclePlanKey($workspace))->toBe('pro');

    Carbon::setTestNow('2027-03-09 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Grace)
        ->and(lifecyclePlanKey($workspace))->toBe('pro');

    Carbon::setTestNow('2027-03-16 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and(lifecyclePlanKey($workspace))->toBe('free')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.past_due', 'subscription.grace', 'subscription.expired']);
});

it('cancels a recurring subscription at the end of its period, keeping the plan until then', function (): void {
    $workspace = enterWorkspace();
    $subscription = Subscription::factory()->recurring()->create(['current_period_end' => now()->addDays(10)]);

    app(SubscriptionLifecycle::class)->cancel($subscription, (int) $workspace->owner->id);

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Canceled)
        ->and($subscription->cancel_at_period_end)->toBeTrue()
        ->and(lifecyclePlanKey($workspace))->toBe('pro');

    Carbon::setTestNow('2027-03-11 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect($subscription->refresh()->status)->toBe(SubscriptionStatus::Expired)
        ->and(lifecyclePlanKey($workspace))->toBe('free')
        ->and(lifecycleAudit($workspace))->toBe(['subscription.canceled', 'subscription.expired']);
});

it('refuses to cancel a trial, a canceled or an ended subscription', function (string $state): void {
    enterWorkspace();
    $subscription = Subscription::factory()->{$state}()->create();

    expect(fn () => app(SubscriptionLifecycle::class)->cancel($subscription))->toThrow(fn (BillingActionRefused $refused) => expect($refused->reason)->toBe('not_cancelable'));
})->with(['trialing', 'canceled', 'expired']);

it('starts a new subscription for another plan and ends the old one', function (): void {
    $workspace = enterWorkspace();
    $pro = Subscription::factory()->create();

    $business = app(SubscriptionLifecycle::class)->applyPeriod(lifecyclePlan('business'), 12, BillingMode::Prepaid, 'EGP', 'manual');

    expect($pro->refresh()->status)->toBe(SubscriptionStatus::Canceled)
        ->and($pro->ended_at)->not->toBeNull()
        ->and($business->status)->toBe(SubscriptionStatus::Active)
        ->and(Subscription::query()->current()->count())->toBe(1)
        ->and(Subscription::query()->count())->toBe(2)
        ->and(lifecyclePlanKey($workspace))->toBe('business');
});

it('gives the subscription\'s plan in each status that keeps it, and the fallback otherwise', function (?string $state, array $attributes, string $plan): void {
    $workspace = enterWorkspace();

    if ($state !== null) {
        Subscription::factory()->{$state}()->create($attributes);
    }

    expect(lifecyclePlanKey($workspace))->toBe($plan);
})->with([
    'trialing' => ['trialing', [], 'pro'],
    'active' => ['recurring', [], 'pro'],
    'past due' => ['pastDue', [], 'pro'],
    'grace' => ['grace', [], 'pro'],
    'canceled, period running' => ['canceled', ['current_period_end' => '2027-03-02 10:00:00'], 'pro'],
    'canceled, period over' => ['canceled', ['current_period_end' => '2027-03-01 09:59:00'], 'free'],
    'expired' => ['expired', [], 'free'],
    'none' => [null, [], 'free'],
]);

it('gives the plan of the subscription, whichever it is', function (): void {
    $workspace = enterWorkspace();
    Subscription::factory()->onPlan('business')->create();

    expect(lifecyclePlanKey($workspace))->toBe('business');
});

it('falls back to the beta plan, not the free plan, when a beta workspace\'s subscription ends', function (): void {
    config(['beta.pro_until' => '2027-12-31']);
    $workspace = enterWorkspace(Workspace::factory()->beta()->create());
    Subscription::factory()->onPlan('business')->expired()->create();

    expect(lifecyclePlanKey($workspace))->toBe('pro');

    config(['beta.pro_until' => '2027-02-28']);

    expect(lifecyclePlanKey($workspace))->toBe('free');
});

it('keeps one current subscription per workspace in the database', function (): void {
    enterWorkspace();
    Subscription::factory()->create();

    expect(fn () => Subscription::factory()->create())->toThrow(UniqueConstraintViolationException::class);
});
