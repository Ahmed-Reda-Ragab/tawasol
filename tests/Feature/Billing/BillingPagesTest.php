<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
});

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $make
 * @return TResult
 */
function insideBillingWorkspace(Workspace $workspace, Closure $make): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $make);
}

it('shows a workspace without a subscription its free plan, the meters and the way to the plans', function (): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('billing.index'))
        ->assertOk()
        ->assertSeeText(__('billing.index.on_plan', ['plan' => 'Free']))
        ->assertSeeText(__('billing.meters.title'))
        ->assertSeeText(__('billing.meters.websites_max.label'))
        ->assertSeeText(__('billing.meters.websites_published_max.label'))
        ->assertSeeText(__('billing.meters.storage_mb.label'))
        ->assertSeeText(__('billing.index.history_empty'))
        ->assertSee(route('billing.plans.index'))
        ->assertDontSeeText(__('billing.index.cancel'));
});

it('shows a running subscription with its end, its payments and the cancel dialog', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insideBillingWorkspace($workspace, function (): Payment {
        Subscription::factory()->create(['current_period_end' => now()->addDays(10)]);
        Payment::factory()->create();

        return Payment::factory()->paid()->create();
    });

    $this->actingAs($workspace->owner)
        ->get(route('billing.index'))
        ->assertOk()
        ->assertSeeText('Pro')
        ->assertSeeText(__('billing.statuses.active'))
        ->assertSeeText(__('billing.index.pending_title'))
        ->assertSeeText($payment->receipt_number)
        ->assertSee(route('billing.payments.receipt', $payment))
        ->assertSeeText(__('billing.index.cancel_title'))
        ->assertSee('cancel-subscription', false)
        ->assertDontSee('window.confirm', false);
});

it('compares the public plans from the database, priced in the currency and period asked', function (): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('billing.plans.index', ['currency' => 'USD', 'period' => 12]))
        ->assertOk()
        ->assertSeeText(['Free', 'Pro', 'Business'])
        ->assertSee('$90.00')
        ->assertSee('$240.00')
        ->assertSeeText(__('billing.features.custom_domain'))
        ->assertSeeText(__('billing.plans_page.trial_action'))
        ->assertSee('name="period" value="12"', false);
});

it('prices in the workspace currency first, and ignores a currency or period not offered', function (): void {
    $workspace = Workspace::factory()->create(['currency' => 'EGP']);

    $this->actingAs($workspace->owner)
        ->get(route('billing.plans.index', ['currency' => 'EUR', 'period' => 6]))
        ->assertOk()
        ->assertSee('name="currency" value="EGP"', false)
        ->assertSee('name="period" value="1"', false);
});

it('shows the plans in Arabic', function (): void {
    $workspace = Workspace::factory()->create();
    $workspace->owner->forceFill(['locale' => 'ar'])->save();

    $this->actingAs($workspace->owner)
        ->get(route('billing.plans.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSeeText(__('billing.plans.pro.name', [], 'ar'))
        ->assertSeeText(__('billing.features.websites_max', [], 'ar'));
});

it('hides the trial button once the trial was used', function (): void {
    $workspace = Workspace::factory()->create();
    insideBillingWorkspace($workspace, fn (): Subscription => Subscription::factory()->trialing()->expired()->create());

    $this->actingAs($workspace->owner)
        ->get(route('billing.plans.index'))
        ->assertOk()
        ->assertDontSeeText(__('billing.plans_page.trial_action'));
});

it('shows a pending manual payment with the instructions and the reference code', function (): void {
    $workspace = Workspace::factory()->create();
    $payment = insideBillingWorkspace($workspace, fn (): Payment => Payment::factory()->create());

    $this->actingAs($workspace->owner)
        ->get(route('billing.payments.show', $payment))
        ->assertOk()
        ->assertSeeText($payment->reference)
        ->assertSeeText(__('billing.checkout.methods.bank_transfer'))
        ->assertSeeText(__('billing.checkout.methods.instapay'))
        ->assertSeeText(__('billing.checkout.methods.wallet'))
        ->assertSeeText(__('billing.checkout.after'));
});

it('prints a paid payment\'s receipt as a page of its own, and has none for an unpaid one', function (): void {
    $workspace = Workspace::factory()->create(['name' => 'Sara Studio']);
    [$paid, $pending] = insideBillingWorkspace($workspace, fn (): array => [Payment::factory()->paid()->create(), Payment::factory()->create()]);

    $this->actingAs($workspace->owner)
        ->get(route('billing.payments.receipt', $paid))
        ->assertOk()
        ->assertSeeText($paid->receipt_number)
        ->assertSeeText('Sara Studio')
        ->assertSeeText(__('billing.receipt.print'))
        ->assertSee('window.print()', false)
        ->assertDontSee('id="sidebar"', false);

    $this->get(route('billing.payments.receipt', $pending))->assertNotFound();
});

it('keeps payments, receipts and the fake checkout to their workspace', function (string $route): void {
    $status = $route === 'billing.payments.receipt' ? PaymentStatus::Paid : PaymentStatus::Pending;

    workspaceIsolation(fn (): Payment => Payment::factory()->create([
        'status' => $status,
        'gateway' => $route === 'billing.fake-checkout.show' ? 'fake' : 'manual',
        'receipt_number' => $status === PaymentStatus::Paid ? 'TW-2027-000001' : null,
    ]))
        ->view(fn (Payment $payment): string => route($route, $payment))
        ->assert();
})->with(['billing.payments.show', 'billing.payments.receipt', 'billing.fake-checkout.show']);

it('lists only the workspace\'s own payments on the billing page', function (): void {
    workspaceIsolation(fn (): Payment => Payment::factory()->paid()->create())
        ->list(route('billing.index'), fn (Payment $payment): string => (string) $payment->receipt_number)
        ->assert();
});

it('sends guests to the sign-in page', function (string $route): void {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['billing.index', 'billing.plans.index', 'billing.published-websites.edit']);
