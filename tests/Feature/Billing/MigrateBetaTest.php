<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Mail\FounderDiscountMail;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\FounderDiscounts;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
    Carbon::setTestNow('2027-07-01 10:00:00');
    config([
        'beta.pro_until' => '2027-06-30',
        'billing.founder_discount' => ['plan' => 'pro', 'percent' => 30, 'months' => 12, 'first_period_days' => 30],
    ]);
});

/**
 * A beta workspace whose owner reads Arabic, unless another language is given.
 */
function founderWorkspace(string $locale = 'ar'): Workspace
{
    return Workspace::factory()->beta()->for(User::factory()->create(['locale' => $locale]), 'owner')->create();
}

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $callback
 * @return TResult
 */
function insideFounderWorkspace(Workspace $workspace, Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $callback);
}

/**
 * @return list<string>
 */
function founderAuditActions(Workspace $workspace): array
{
    return AdminAuditLog::query()->where('subject_id', $workspace->id)->orderBy('id')->pluck('action')->all();
}

it('lists what it would do in a dry run, and changes nothing', function (): void {
    $beta = founderWorkspace();
    $other = Workspace::factory()->create();
    $leaving = Workspace::factory()->beta()->create(['deletion_requested_at' => now(), 'purge_after' => now()->addDays(14)]);
    $deleted = Workspace::factory()->beta()->create();
    $deleted->delete();

    $this->artisan('billing:migrate-beta')
        ->expectsOutputToContain('Founder offer: the pro plan free until 2027-07-31 for workspaces without a paid plan, then 30% off every payment ordered until 2028-07-01.')
        ->expectsOutputToContain('would get: pro free until 2027-07-31')
        ->expectsOutputToContain('Dry run: 1 workspace(s) would be migrated, 0 skipped.')
        ->doesntExpectOutputToContain($other->id)
        ->doesntExpectOutputToContain($leaving->id)
        ->assertSuccessful();

    expect(Subscription::withoutWorkspaceScope()->count())->toBe(0)
        ->and(founderAuditActions($beta))->toBe([]);

    Mail::assertNothingQueued();
});

it('starts a free founder period on Pro for a beta workspace without a paid plan, with the discount after it', function (): void {
    $workspace = founderWorkspace();

    $this->artisan('billing:migrate-beta', ['--force' => true])
        ->expectsOutputToContain('Migrated 1 workspace(s), skipped 0, failed 0.')
        ->assertSuccessful();

    $subscription = insideFounderWorkspace($workspace, fn (): Subscription => Subscription::query()->current()->sole());

    expect($subscription)
        ->status->toBe(SubscriptionStatus::Active)
        ->billing_mode->toBe(BillingMode::Prepaid)
        ->discount_percent->toBe(30)
        ->and($subscription->plan->key)->toBe('pro')
        ->and($subscription->current_period_end->toDateTimeString())->toBe('2027-07-31 10:00:00')
        ->and($subscription->discount_ends_at->toDateTimeString())->toBe('2028-07-01 10:00:00')
        ->and(app(Entitlements::class)->for($workspace->toContext())->plan)->toBe('pro')
        ->and(founderAuditActions($workspace))->toBe(['subscription.founder_started']);

    Mail::assertQueued(FounderDiscountMail::class, function (FounderDiscountMail $mail) use ($workspace): bool {
        $html = $mail->render();

        return $mail->hasTo($workspace->owner->email)
            && $mail->locale === 'ar'
            && $mail->percent === 30
            && $mail->freeUntil?->toDateString() === '2027-07-31'
            && str_contains($html, 'شكرًا لأنك من مؤسسي تواصل')
            && str_contains($html, route('billing.plans.index'));
    });
});

it('adds the discount to a plan the workspace already pays for', function (): void {
    $workspace = founderWorkspace('en');
    $paid = insideFounderWorkspace($workspace, fn (): Subscription => Subscription::factory()->create(['plan_id' => app(PlanCatalog::class)->find('business')->id]));

    $this->artisan('billing:migrate-beta', ['--force' => true])->assertSuccessful();

    $subscription = insideFounderWorkspace($workspace, fn (): Subscription => Subscription::query()->current()->sole());

    expect($subscription->id)->toBe($paid->id)
        ->and($subscription->discount_percent)->toBe(30)
        ->and($subscription->current_period_end->toDateTimeString())->toBe($paid->current_period_end->toDateTimeString())
        ->and(founderAuditActions($workspace))->toBe(['subscription.founder_discount']);

    Mail::assertQueued(FounderDiscountMail::class, fn (FounderDiscountMail $mail): bool => $mail->locale === 'en'
        && $mail->freeUntil === null
        && str_contains($mail->render(), 'you get 30% off every payment you order until'));
});

it('skips the workspaces it migrated already, and emails each owner once', function (): void {
    $workspace = founderWorkspace();

    $this->artisan('billing:migrate-beta', ['--force' => true])->assertSuccessful();
    $this->artisan('billing:migrate-beta', ['--force' => true])
        ->expectsOutputToContain('skipped: has its founder discount already')
        ->expectsOutputToContain('Migrated 0 workspace(s), skipped 1, failed 0.')
        ->assertSuccessful();

    expect(insideFounderWorkspace($workspace, fn (): int => Subscription::query()->count()))->toBe(1);

    Mail::assertQueuedCount(1);
});

it('starts the founder period when the beta ends, when it runs before', function (): void {
    Carbon::setTestNow('2027-06-20 10:00:00');
    $workspace = founderWorkspace();

    $this->artisan('billing:migrate-beta', ['--force' => true])->assertSuccessful();

    $subscription = insideFounderWorkspace($workspace, fn (): Subscription => Subscription::query()->current()->sole());

    expect($subscription->current_period_end->toDateString())->toBe('2027-07-30')
        ->and($subscription->discount_ends_at->toDateString())->toBe('2028-06-30');
});

it('refuses to migrate while the beta plan has no last day', function (): void {
    config(['beta.pro_until' => null]);
    founderWorkspace();

    $this->artisan('billing:migrate-beta')->expectsOutputToContain('BETA_PRO_UNTIL is not a date')->assertSuccessful();
    $this->artisan('billing:migrate-beta', ['--force' => true])->assertFailed();

    expect(Subscription::withoutWorkspaceScope()->count())->toBe(0);
});

it('refuses an offer that is not a discount on a paid plan', function (array $offer): void {
    config(['billing.founder_discount' => [...config('billing.founder_discount'), ...$offer]]);
    founderWorkspace();

    $this->artisan('billing:migrate-beta', ['--force' => true])
        ->expectsOutputToContain('config billing.founder_discount needs a paid plan')
        ->assertFailed();
})->with([
    'the free plan' => [['plan' => 'free']],
    'an unknown plan' => [['plan' => 'gold']],
    'no percent' => [['percent' => 0]],
    'everything free' => [['percent' => 100]],
    'no months' => [['months' => 0]],
]);

it('takes the founder discount off the payments ordered before it ends, keeping the list price', function (): void {
    $workspace = founderWorkspace('en');
    $this->artisan('billing:migrate-beta', ['--force' => true])->assertSuccessful();

    $this->actingAs($workspace->owner)->post(route('billing.checkout.store'), ['plan' => 'pro', 'currency' => 'EGP', 'period' => 3]);
    $payment = insideFounderWorkspace($workspace, fn (): Payment => Payment::query()->sole());

    expect($payment->only(['amount', 'list_amount', 'discount_percent']))->toBe(['amount' => 38430, 'list_amount' => 54900, 'discount_percent' => 30]);

    $this->get(route('billing.payments.show', $payment))
        ->assertOk()
        ->assertSee('data-founder-price', false)
        ->assertSeeText('founder discount 30%');

    Carbon::setTestNow('2028-07-02 10:00:00');
    $this->post(route('billing.checkout.store'), ['plan' => 'pro', 'currency' => 'USD', 'period' => 1]);
    $later = insideFounderWorkspace($workspace, fn (): Payment => Payment::query()->where('currency', 'USD')->sole());

    expect($later->only(['amount', 'list_amount', 'discount_percent']))->toBe(['amount' => 900, 'list_amount' => null, 'discount_percent' => null]);
});

it('shows the founder discount on the billing and plans pages', function (string $locale, string $text): void {
    $workspace = founderWorkspace($locale);
    $this->artisan('billing:migrate-beta', ['--force' => true])->assertSuccessful();

    foreach (['billing.index', 'billing.plans.index'] as $route) {
        $this->actingAs($workspace->owner)->get(route($route))
            ->assertOk()
            ->assertSee('data-founder-discount', false)
            ->assertSeeText($text);
    }

    $this->actingAs(Workspace::factory()->create()->owner)->get(route('billing.index'))->assertDontSee('data-founder-discount', false);
})->with([
    'Arabic' => ['ar', 'خصم المؤسسين'],
    'English' => ['en', 'Founder discount'],
]);

it('rounds a discounted amount half up, in minor units', function (int $amount, int $percent, int $expected): void {
    expect(FounderDiscounts::apply($amount, $percent))->toBe($expected);
})->with([
    [19900, 30, 13930],
    [999, 33, 669],
    [900, 50, 450],
    [1, 50, 1],
]);
