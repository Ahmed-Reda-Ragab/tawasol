<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Localization\LocalizedFormatter;
use Database\Seeders\BillingPlansSeeder;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
});

it('shows every public plan with its price in Arabic and English, right to left in Arabic', function (string $locale, string $dir): void {
    $this->withSession([SetLocale::SESSION_KEY => $locale])
        ->get(route('pricing'))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'"', false)
        ->assertSee('data-plan="free"', false)
        ->assertSee('data-plan="pro"', false)
        ->assertSee('data-plan="business"', false)
        ->assertSeeText(__('pricing.free_price', [], $locale))
        ->assertSeeText(__('billing.features.crm_export', [], $locale))
        ->assertSee('data-plan-comparison', false);
})->with([
    'Arabic' => ['ar', 'rtl'],
    'English' => ['en', 'ltr'],
]);

it('prices the plans in the currency and period chosen, with the saving against paying monthly', function (): void {
    app()->setLocale('en');
    $format = LocalizedFormatter::current();
    $yearly = config('billing.prices.pro.USD.12');
    $monthly = config('billing.prices.pro.USD.1');
    $saving = (int) floor(100 - ($yearly * 100 / ($monthly * 12)));

    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('pricing', ['currency' => 'USD', 'period' => 12]))
        ->assertOk()
        ->assertSee($format->money($yearly, 'USD'), false)
        ->assertSeeText(__('pricing.saving', ['percent' => $saving], 'en'))
        ->assertSee('aria-current="true"', false);
});

it('falls back to the first currency and the monthly period for anything else', function (): void {
    app()->setLocale('en');

    $this->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get(route('pricing', ['currency' => 'EUR', 'period' => 7]))
        ->assertOk()
        ->assertSee(LocalizedFormatter::current()->money(config('billing.prices.pro.EGP.1'), 'EGP'), false)
        ->assertDontSee('data-saving', false);
});

it('sends visitors to sign up, and signed-in owners to their plans page', function (): void {
    $this->get(route('pricing'))->assertOk()->assertSee('href="'.route('register').'"', false);

    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->get(route('pricing', ['currency' => 'USD', 'period' => 3]))
        ->assertOk()
        ->assertSee('href="'.e(route('billing.plans.index', ['currency' => 'USD', 'period' => 3])).'"', false);
});

it('is linked from the home page header', function (): void {
    $this->get(route('home'))->assertOk()->assertSee('href="'.route('pricing').'"', false)->assertSee('href="'.route('help.index').'"', false);
});
