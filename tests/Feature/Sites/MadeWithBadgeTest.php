<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocale;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
});

/**
 * A website published at nour.{sites.domain} in Arabic and English, on the free plan.
 */
function badgePublishedNour(Workspace $workspace): Website
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), function () use ($workspace): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create();
        $website = app(CreateWebsite::class)->handle('Nour', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'nour']);
        app(PublishWebsite::class)->handle($website, $workspace->owner);

        return $website;
    });
}

it('shows the badge on a free-plan website in its language, linking home with the referral and the address only', function (string $path, string $locale, string $label): void {
    badgePublishedNour(Workspace::factory()->create());
    $expected = rtrim((string) config('app.url'), '/').'/?'.http_build_query(['lang' => $locale, 'ref' => 'badge', 'site' => 'nour']);

    $this->get(SiteAddress::url('nour').$path)
        ->assertOk()
        ->assertSee('data-made-with', false)
        ->assertSee('href="'.e($expected).'"', false)
        ->assertSeeText($label);
})->with([
    'Arabic' => ['/', 'ar', 'صُنع بواسطة تواصل'],
    'English' => ['/en', 'en', 'Made with Tawasol'],
]);

it('hides the badge on a plan with branding.remove', function (): void {
    $workspace = Workspace::factory()->create();
    badgePublishedNour($workspace);

    app(CurrentWorkspace::class)->runAs($workspace->toContext(), fn () => app(SubscriptionLifecycle::class)->applyPeriod(Plan::query()->where('key', 'pro')->sole(), 1, BillingMode::Prepaid, 'EGP', 'manual'));

    $this->get(SiteAddress::url('nour').'/')->assertOk()->assertDontSee('data-made-with', false);
});

it('counts a visit from the badge once, without cookies or personal data, then shows the plain home page', function (): void {
    badgePublishedNour(Workspace::factory()->create());

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0')
        ->withSession([SetLocale::SESSION_KEY => 'en'])
        ->get('/?ref=badge&site=nour')
        ->assertRedirect(route('home'));

    $event = ProductEvent::query()->where('name', ProductEvents::REFERRAL_VISIT)->sole();

    expect($event->name)->toBe(ProductEvents::REFERRAL_VISIT)
        ->and($event->workspace_id)->toBeNull()
        ->and($event->user_id)->toBeNull()
        ->and($event->properties)->toEqual(['source' => 'badge', 'site' => 'nour', 'locale' => 'en']);
});

it('takes the language from the badge link before counting', function (): void {
    $response = $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome/130.0')
        ->get('/?lang=en&ref=badge&site=nour')
        ->assertRedirect()
        ->assertSessionHas(SetLocale::SESSION_KEY, 'en');

    expect($response->headers->get('Location'))->toEndWith('/?ref=badge&site=nour');
});

it('does not count bots, unknown sources, or keep an address no website has', function (): void {
    $this->withHeader('User-Agent', 'WhatsApp/2.23')->get('/?ref=badge&site=nour')->assertRedirect(route('home'));
    $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome/130.0')->get('/?ref=newsletter')->assertRedirect(route('home'));

    expect(ProductEvent::query()->where('name', ProductEvents::REFERRAL_VISIT)->count())->toBe(0);

    $this->withHeader('User-Agent', 'Mozilla/5.0 Chrome/130.0')->get('/?ref=badge&site=no-such-site')->assertRedirect(route('home'));

    expect(ProductEvent::query()->where('name', ProductEvents::REFERRAL_VISIT)->sole()->properties)->not->toHaveKey('site');
});
