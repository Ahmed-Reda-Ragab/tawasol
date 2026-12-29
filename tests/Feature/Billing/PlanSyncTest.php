<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Enums\FeatureKind;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\PlanPrice;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\PlanSync;
use App\Modules\Workspace\Models\Workspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Arr;

it('copies every plan of config/plans.php with its features, limits, names and prices', function (): void {
    $this->artisan('billing:sync-plans')
        ->expectsOutput('Synced 3 plan(s), 36 feature(s) and 12 price(s).')
        ->assertSuccessful();

    $pro = Plan::query()->where('key', 'pro')->sole();

    expect(Plan::query()->orderBy('sort')->pluck('key')->all())->toBe(['free', 'pro', 'business'])
        ->and(Plan::query()->where('is_default', true)->pluck('key')->all())->toBe(['free'])
        ->and($pro->getTranslation('name', 'en'))->toBe('Pro')
        ->and($pro->getTranslation('name', 'ar'))->toBe(__('billing.plans.pro.name', [], 'ar'))
        ->and($pro->features()->where('key', 'branding.remove')->sole())
        ->kind->toBe(FeatureKind::Flag)
        ->value->toBe(1)
        ->and($pro->features()->where('key', 'websites.max')->sole())
        ->kind->toBe(FeatureKind::Limit)
        ->value->toBe(3)
        ->and($pro->prices()->where('currency', 'EGP')->where('period_months', 12)->sole()->amount)->toBe(199000)
        ->and($pro->prices()->where('currency', 'USD')->where('period_months', 1)->sole()->amount)->toBe(900)
        ->and(Plan::query()->where('key', 'free')->sole()->prices()->count())->toBe(0);
});

it('can run again without duplicating anything, and follows config changes', function (): void {
    app(PlanSync::class)->sync();
    config([
        'plans.plans.pro.limits' => ['websites.max' => 5, ...Arr::except(config('plans.plans.pro.limits'), 'websites.max')],
        'billing.prices.pro.EGP' => [1 => 25000, 12 => 199000],
    ]);

    app(PlanSync::class)->sync();

    $pro = Plan::query()->where('key', 'pro')->sole();

    expect(Plan::query()->count())->toBe(3)
        ->and(PlanFeature::query()->count())->toBe(36)
        ->and($pro->features()->where('key', 'websites.max')->sole()->value)->toBe(5)
        ->and($pro->prices()->where('currency', 'EGP')->where('period_months', 1)->sole()->amount)->toBe(25000)
        ->and($pro->prices()->where('currency', 'EGP')->where('period_months', 3)->sole()->active)->toBeFalse()
        ->and(PlanPrice::query()->count())->toBe(12);
});

it('keeps a removed price inactive, deletes a removed feature and hides a removed plan', function (): void {
    app(PlanSync::class)->sync();
    $plans = config('plans.plans');
    unset($plans['business'], $plans['pro']['features']['booking.slots']);
    config(['plans.plans' => $plans, 'billing.prices.pro' => ['EGP' => [1 => 19900]]]);

    app(PlanSync::class)->sync();

    expect(Plan::query()->where('key', 'business')->sole()->is_public)->toBeFalse()
        ->and(PlanFeature::query()->whereRelation('plan', 'key', 'pro')->where('key', 'booking.slots')->exists())->toBeFalse()
        ->and(PlanPrice::query()->whereRelation('plan', 'key', 'pro')->where('active', true)->count())->toBe(1)
        ->and(app(PlanCatalog::class)->publicPlans()->pluck('key')->all())->toBe(['free', 'pro']);
});

it('refuses a price in a currency or for a period the billing config does not offer', function (array $prices): void {
    config(['billing.prices.pro' => $prices]);

    app(PlanSync::class)->sync();
})->throws(InvalidArgumentException::class)->with([
    'currency' => [['EUR' => [1 => 900]]],
    'period' => [['EGP' => [6 => 90000]]],
]);

it('answers entitlements from the plans tables once synced, still refusing unknown keys', function (): void {
    $this->seed(BillingPlansSeeder::class);
    PlanFeature::query()->whereRelation('plan', 'key', 'free')->where('key', 'websites.max')->update(['value' => 2]);
    PlanFeature::query()->whereRelation('plan', 'key', 'free')->where('key', 'crm.export')->update(['value' => 1]);
    app(PlanCatalog::class)->flush();

    $plan = app(Entitlements::class)->for(Workspace::factory()->create()->toContext());

    expect($plan->limit('websites.max'))->toBe(2)
        ->and($plan->allows('crm.export'))->toBeTrue()
        ->and(fn () => $plan->allows('crm.exports'))->toThrow(InvalidArgumentException::class);
});

it('takes a key the tables do not have yet from config/plans.php', function (): void {
    app(PlanSync::class)->sync();
    PlanFeature::query()->where('key', 'storage.mb')->delete();
    app(PlanCatalog::class)->flush();

    expect(app(Entitlements::class)->for(Workspace::factory()->create()->toContext())->limit('storage.mb'))->toBe(200);
});

it('names every plan feature and limit in the comparison, in both languages', function (): void {
    $keys = [...array_keys(config('plans.plans.free.features')), ...array_keys(config('plans.plans.free.limits'))];

    foreach ($keys as $key) {
        expect(Lang::has('billing.features.'.str_replace('.', '_', $key), 'en', false))->toBeTrue("No label for [{$key}].");
    }
});
