<?php

declare(strict_types=1);

use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Localization\LocalizedFormatter;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    config(['billing.launch_discount' => ['percent' => 50, 'until' => null]]);

    $this->workspace = Workspace::factory()->create();
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    app()->setLocale('en');
    $this->list = config('billing.prices.pro.EGP.1');
});

/**
 * Gives the workspace a founder discount of this percent for a year.
 */
function launchFounderDiscount(int $percent): void
{
    app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), fn () => Subscription::factory()->create()
        ->forceFill(['discount_percent' => $percent, 'discount_ends_at' => now()->addYear()])->save());
}

function launchCheckout(): Payment
{
    test()->actingAs(test()->workspace->owner)
        ->post(route('billing.checkout.store'), ['plan' => 'pro', 'currency' => 'EGP', 'period' => 1])
        ->assertSessionHasNoErrors();

    return Payment::withoutWorkspaceScope()->sole();
}

it('shows the launch price with the list price struck through on the public pricing page', function (): void {
    $format = LocalizedFormatter::current();

    $this->withSession(['locale' => 'en'])->get(route('pricing', ['currency' => 'EGP', 'period' => 1]))
        ->assertOk()
        ->assertSee('data-launch-discount', false)
        ->assertSee('<s><bdi>'.$format->money($this->list, 'EGP').'</bdi></s>', false)
        ->assertSee('data-price><bdi>'.$format->money(intdiv($this->list, 2), 'EGP').'</bdi>', false);
});

it('charges the bigger of the launch and founder discounts, never both', function (?int $founder, int $expected): void {
    if ($founder !== null) {
        launchFounderDiscount($founder);
    }

    $payment = launchCheckout();

    expect($payment->discount_percent)->toBe($expected)
        ->and($payment->list_amount)->toBe($this->list)
        ->and($payment->amount)->toBe((int) round($this->list * (100 - $expected) / 100));
})->with([
    'no founder discount' => [null, 50],
    'a smaller founder discount' => [30, 50],
    'a bigger founder discount' => [60, 60],
]);

it('names on the plans page the discount that applies', function (int $founder, string $shown, string $hidden): void {
    launchFounderDiscount($founder);

    $this->actingAs($this->workspace->owner)->get(route('billing.plans.index', ['currency' => 'EGP', 'period' => 1]))
        ->assertOk()
        ->assertSee($shown, false)
        ->assertDontSee($hidden, false)
        ->assertSee('data-list-price', false);
})->with([
    'launch' => [30, 'data-launch-discount', 'data-founder-discount'],
    'founder' => [60, 'data-founder-discount', 'data-launch-discount'],
]);

it('stops after its last day, and when the percent is 0', function (array $discount): void {
    config(['billing.launch_discount' => $discount]);
    $this->travelTo('2027-07-01 00:30:00');

    $this->get(route('pricing'))->assertOk()->assertDontSee('data-launch-discount', false)->assertDontSee('data-list-price', false);

    expect(launchCheckout()->only(['amount', 'list_amount', 'discount_percent']))
        ->toBe(['amount' => $this->list, 'list_amount' => null, 'discount_percent' => null]);
})->with([
    'over' => [['percent' => 50, 'until' => '2027-06-30']],
    'off' => [['percent' => 0, 'until' => null]],
]);

it('does not sell what is not built yet', function (string $feature): void {
    $this->get(route('pricing'))->assertOk()->assertDontSeeText(__('billing.features.'.$feature, [], 'ar'));
    $this->actingAs($this->workspace->owner)->get(route('billing.plans.index'))->assertOk()->assertDontSeeText(__('billing.features.'.$feature));
})->with(['templates_premium', 'booking_slots', 'custom_domain', 'team_members_max']);
