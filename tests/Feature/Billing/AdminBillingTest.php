<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Mail\PaymentReceivedMail;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
    Carbon::setTestNow('2027-03-01 10:00:00');
});

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $make
 * @return TResult
 */
function insideAdminBillingWorkspace(Workspace $workspace, Closure $make): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $make);
}

/**
 * Signs in as staff, with the password confirmed at the test's clock (it runs in 2027).
 */
function adminBillingSignIn(): User
{
    $staff = signInAsStaff();
    test()->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);

    return $staff;
}

function adminBillingCurrent(Workspace $workspace): ?Subscription
{
    return insideAdminBillingWorkspace($workspace, fn (): ?Subscription => Subscription::query()->current()->first());
}

it('keeps the billing tools from everyone but staff', function (string $method, Closure $uri): void {
    $workspace = Workspace::factory()->create();
    $payment = insideAdminBillingWorkspace($workspace, fn (): Payment => Payment::factory()->create());
    $data = ['reason' => 'Bank transfer arrived', 'plan' => 'pro', 'months' => 1];

    $this->call($method, $uri($workspace, $payment), $data)->assertRedirect(route('login'));

    $this->actingAs($workspace->owner)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->call($method, $uri($workspace, $payment), $data)
        ->assertNotFound();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and(adminBillingCurrent($workspace))->toBeNull()
        ->and(AdminAuditLog::query()->exists())->toBeFalse();
})->with([
    'billing list' => ['GET', fn (): string => route('admin.billing.index')],
    'workspace billing' => ['GET', fn (Workspace $workspace): string => route('admin.billing.workspaces.show', $workspace->id)],
    'grant' => ['POST', fn (Workspace $workspace): string => route('admin.billing.workspaces.grant.store', $workspace->id)],
    'trial' => ['POST', fn (Workspace $workspace): string => route('admin.billing.workspaces.trial.store', $workspace->id)],
    'confirm a payment' => ['POST', fn (Workspace $workspace, Payment $payment): string => route('admin.billing.payments.confirmation.store', $payment->id)],
]);

it('lists the manual payments waiting for confirmation across workspaces, oldest first', function (): void {
    $sara = Workspace::factory()->create(['name' => 'Sara Studio']);
    $omar = Workspace::factory()->create(['name' => 'Omar Law']);
    $older = insideAdminBillingWorkspace($omar, fn (): Payment => Payment::factory()->create(['created_at' => now()->subDays(2)]));
    $newer = insideAdminBillingWorkspace($sara, fn (): Payment => Payment::factory()->create());
    $paid = insideAdminBillingWorkspace($sara, fn (): Payment => Payment::factory()->paid()->create());
    $card = insideAdminBillingWorkspace($sara, fn (): Payment => Payment::factory()->create(['gateway' => 'fake']));
    adminBillingSignIn();

    $this->get(route('admin.billing.index'))
        ->assertOk()
        ->assertSeeInOrder([$older->reference, $newer->reference])
        ->assertSeeText(['Sara Studio', 'Omar Law'])
        ->assertDontSeeText($paid->reference)
        ->assertDontSeeText($card->reference)
        ->assertSee(route('admin.billing.payments.confirmation.store', $older->id));
});

it('finds a workspace by name and a payment by its reference or receipt number', function (): void {
    $workspace = Workspace::factory()->create(['name' => 'Sara Studio']);
    $paid = insideAdminBillingWorkspace($workspace, fn (): Payment => Payment::factory()->paid()->create());
    adminBillingSignIn();

    $this->get(route('admin.billing.index', ['q' => 'Sara']))
        ->assertOk()
        ->assertSee(route('admin.billing.workspaces.show', $workspace->id));

    $this->get(route('admin.billing.index', ['q' => strtolower((string) $paid->receipt_number)]))
        ->assertOk()
        ->assertSeeText($paid->receipt_number)
        ->assertSee(route('admin.billing.workspaces.show', $workspace->id));

    $this->get(route('admin.billing.index', ['q' => 'nothing-like-this']))
        ->assertOk()
        ->assertSeeText(__('billing.admin.no_results'));
});

it('shows a workspace\'s plan, subscriptions and payments, and 404 for an unknown one', function (): void {
    $workspace = Workspace::factory()->create();
    [, $payment] = insideAdminBillingWorkspace($workspace, fn (): array => [Subscription::factory()->onPlan('business')->create(), Payment::factory()->paid()->create()]);
    adminBillingSignIn();

    $this->get(route('admin.billing.workspaces.show', $workspace->id))
        ->assertOk()
        ->assertSeeText('Business')
        ->assertSeeText(__('billing.statuses.active'))
        ->assertSeeText($payment->receipt_number)
        ->assertSeeText(__('billing.admin.grant_title'))
        ->assertSeeText(__('billing.admin.trial_title'));

    $this->get(route('admin.billing.workspaces.show', '01HZZZZZZZZZZZZZZZZZZZZZZZ'))->assertNotFound();
});

it('grants a plan for some months with a reason, then extends it', function (): void {
    $workspace = Workspace::factory()->create();
    $staff = adminBillingSignIn();

    $this->post(route('admin.billing.workspaces.grant.store', $workspace->id), ['plan' => 'business', 'months' => 2, 'reason' => 'Paid in cash at the office'])
        ->assertRedirect(route('admin.billing.workspaces.show', $workspace->id))
        ->assertSessionHas('status');

    $subscription = adminBillingCurrent($workspace);
    expect($subscription)
        ->status->toBe(SubscriptionStatus::Active)
        ->current_period_end->toDateTimeString()->toBe('2027-05-01 10:00:00');

    $audit = AdminAuditLog::query()->where('action', 'subscription.granted')->sole();
    expect($audit)
        ->actor_id->toBe($staff->id)
        ->reason->toBe('Paid in cash at the office')
        ->subject_id->toBe($workspace->id);

    $this->post(route('admin.billing.workspaces.grant.store', $workspace->id), ['plan' => 'business', 'months' => 1, 'reason' => 'One more month as a thank-you'])
        ->assertRedirect();

    expect(adminBillingCurrent($workspace)?->current_period_end?->toDateTimeString())->toBe('2027-06-01 10:00:00')
        ->and(AdminAuditLog::query()->where('action', 'subscription.renewed')->sole()->reason)->toBe('One more month as a thank-you');
});

it('requires a reason, a known plan and a sensible number of months to grant', function (array $input, string $field): void {
    $workspace = Workspace::factory()->create();
    adminBillingSignIn();

    $this->post(route('admin.billing.workspaces.grant.store', $workspace->id), [...['plan' => 'pro', 'months' => 1, 'reason' => 'Paid by cheque'], ...$input])
        ->assertSessionHasErrors($field);

    expect(adminBillingCurrent($workspace))->toBeNull();
})->with([
    'no reason' => [['reason' => ''], 'reason'],
    'short reason' => [['reason' => 'ok'], 'reason'],
    'unknown plan' => [['plan' => 'gold'], 'plan'],
    'no months' => [['months' => 0], 'months'],
    'too many months' => [['months' => 37], 'months'],
]);

it('starts a trial for a workspace that already had one, with a reason', function (): void {
    $workspace = Workspace::factory()->create();
    insideAdminBillingWorkspace($workspace, fn (): Subscription => Subscription::factory()->trialing()->expired()->create());
    $staff = adminBillingSignIn();

    $this->post(route('admin.billing.workspaces.trial.store', $workspace->id), ['reason' => 'Trial ended during an outage'])
        ->assertRedirect(route('admin.billing.workspaces.show', $workspace->id))
        ->assertSessionHas('status', __('billing.admin.trial_started'));

    expect(adminBillingCurrent($workspace)?->status)->toBe(SubscriptionStatus::Trialing)
        ->and(AdminAuditLog::query()->where('action', 'subscription.trial_started')->sole())
        ->actor_id->toBe($staff->id)
        ->reason->toBe('Trial ended during an outage');
});

it('refuses a trial while a plan is paid', function (): void {
    $workspace = Workspace::factory()->create();
    insideAdminBillingWorkspace($workspace, fn (): Subscription => Subscription::factory()->create());
    adminBillingSignIn();

    $this->post(route('admin.billing.workspaces.trial.store', $workspace->id), ['reason' => 'Asked for a trial'])
        ->assertSessionHas('error', __('billing.refused.already_subscribed'));
});

it('marks a pending manual payment paid with a reason: receipt, plan and audit row', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insideAdminBillingWorkspace($workspace, fn (): Payment => Payment::factory()->onPlan('business')->create(['amount' => 49900]));
    $staff = adminBillingSignIn();

    $this->from(route('admin.billing.index'))
        ->post(route('admin.billing.payments.confirmation.store', $payment->id), ['reason' => 'Seen on the bank statement'])
        ->assertRedirect(route('admin.billing.index'))
        ->assertSessionHas('status', __('billing.admin.confirmed', ['number' => 'TW-2027-000001']));

    expect($payment->fresh())
        ->status->toBe(PaymentStatus::Paid)
        ->receipt_number->toBe('TW-2027-000001')
        ->confirmed_by->toBe($staff->id)
        ->and(adminBillingCurrent($workspace)?->plan->key)->toBe('business');

    $audit = AdminAuditLog::query()->where('action', 'payment.paid')->sole();
    expect($audit)
        ->actor_id->toBe($staff->id)
        ->reason->toBe('Seen on the bank statement')
        ->and($audit->meta)->toMatchArray(['payment_id' => $payment->id, 'receipt' => 'TW-2027-000001']);
    Mail::assertQueued(PaymentReceivedMail::class);
});

it('refuses to confirm a payment twice, a card payment, or without a reason', function (): void {
    $workspace = Workspace::factory()->create();
    [$paid, $card, $pending] = insideAdminBillingWorkspace($workspace, fn (): array => [
        Payment::factory()->paid()->create(),
        Payment::factory()->create(['gateway' => 'fake']),
        Payment::factory()->create(),
    ]);
    adminBillingSignIn();

    $this->post(route('admin.billing.payments.confirmation.store', $paid->id), ['reason' => 'Bank transfer seen'])
        ->assertSessionHas('error', __('billing.refused.payment_not_pending'));
    $this->post(route('admin.billing.payments.confirmation.store', $card->id), ['reason' => 'Bank transfer seen'])
        ->assertSessionHas('error', __('billing.refused.not_manual'));
    $this->post(route('admin.billing.payments.confirmation.store', $pending->id), ['reason' => ''])
        ->assertSessionHasErrors('reason');

    expect($card->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($pending->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and(AdminAuditLog::query()->where('action', 'payment.paid')->exists())->toBeFalse();
});
