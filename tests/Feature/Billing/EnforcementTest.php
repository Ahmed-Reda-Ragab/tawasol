<?php

declare(strict_types=1);

use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Themes\Themes;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Database\Seeders\BillingPlansSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    $this->seed(BillingPlansSeeder::class);
    Mail::fake();
});

/**
 * @template TResult
 *
 * @param  Closure(): TResult  $make
 * @return TResult
 */
function insideEnforcementWorkspace(Workspace $workspace, Closure $make): mixed
{
    return app(CurrentWorkspace::class)->runAs($workspace->toContext(), $make);
}

/**
 * A website marked online, without going through the publish checks.
 */
function enforcementLiveWebsite(string $name = 'Live website'): Website
{
    $website = Website::factory()->create(['name' => $name]);
    $version = new WebsiteVersion(['number' => 1, 'snapshot' => [], 'content_hash' => hash('sha256', $name), 'published_at' => now()]);
    $version->website_id = $website->id;
    $version->save();
    $website->forceFill(['status' => WebsiteStatus::Published, 'published_version_id' => $version->id, 'published_at' => now()])->save();

    return $website;
}

/**
 * A website really published at sara.{sites.domain}, with a profile and a service.
 */
function enforcementPublishedSara(Workspace $workspace): Website
{
    return insideEnforcementWorkspace($workspace, function () use ($workspace): Website {
        ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
        Service::factory()->create();
        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar')->locales());
        $website->update(['slug' => 'sara']);
        app(PublishWebsite::class)->handle($website, $workspace->owner);

        return $website;
    });
}

/**
 * Makes the Modern theme premium, as the founder may decide.
 */
function enforcementPremiumModern(): void
{
    $registry = new ThemeRegistry;

    foreach (Themes::all() as $theme) {
        $registry->register($theme->key === 'modern' ? $theme->withPremium() : $theme);
    }

    app()->instance(ThemeRegistry::class, $registry);
}

it('shows the upgrade prompt, naming the limit and linking to the plans, at the website limit', function (): void {
    $workspace = Workspace::factory()->create();
    insideEnforcementWorkspace($workspace, fn (): Website => Website::factory()->create());

    $this->actingAs($workspace->owner)
        ->get(route('websites.create'))
        ->assertRedirect(route('websites.index'))
        ->assertSessionHas('upgrade', 'websites.max');

    $this->followingRedirects()
        ->post(route('websites.store'), ['name' => 'Second', 'preset' => 'freelancer', 'languages' => 'ar'])
        ->assertOk()
        ->assertSee('data-upgrade-prompt="websites.max"', false)
        ->assertSeeText(trans_choice('billing.upgrade.limits.websites_max', 1, ['limit' => '1', 'plan' => 'Free']))
        ->assertSeeText(__('billing.upgrade.better', ['plan' => 'Pro']))
        ->assertSee(route('billing.plans.index'));

    expect(insideEnforcementWorkspace($workspace, fn (): int => Website::query()->count()))->toBe(1);
});

it('lets a Pro workspace create more websites', function (): void {
    $workspace = Workspace::factory()->create();
    insideEnforcementWorkspace($workspace, function (): void {
        Website::factory()->create();
        Subscription::factory()->create();
    });

    $this->actingAs($workspace->owner)->get(route('websites.create'))->assertOk();
});

it('counts a plan without a limit as unlimited on the plans page and in the upgrade prompt', function (): void {
    PlanFeature::query()->whereRelation('plan', 'key', 'business')->where('key', 'websites.max')->update(['value' => null]);
    $workspace = Workspace::factory()->create();
    insideEnforcementWorkspace($workspace, function (): void {
        Subscription::factory()->create();
        Website::factory()->count(3)->create();
    });

    $this->actingAs($workspace->owner)
        ->get(route('billing.plans.index'))
        ->assertOk()
        ->assertSeeText(__('billing.feature_values.unlimited'));

    $this->followingRedirects()
        ->get(route('websites.create'))
        ->assertOk()
        ->assertSee('data-upgrade-prompt="websites.max"', false)
        ->assertSeeText(__('billing.upgrade.better', ['plan' => 'Business']));
});

it('refuses to put another website online at the published limit, and still updates the live one', function (): void {
    $workspace = Workspace::factory()->create();
    $website = enforcementPublishedSara($workspace);
    $draft = insideEnforcementWorkspace($workspace, fn (): Website => Website::factory()->create());

    $this->actingAs($workspace->owner)
        ->post(route('websites.publication.store', $draft))
        ->assertRedirect(route('websites.show', $draft))
        ->assertSessionHas('error', __('publishing.status.limit_reached'))
        ->assertSessionHas('upgrade', 'websites.published.max');

    expect(insideEnforcementWorkspace($workspace, fn (): WebsiteStatus => $draft->refresh()->status))->toBe(WebsiteStatus::Draft);

    $this->post(route('websites.publication.store', $website))->assertSessionHasNoErrors()->assertSessionMissing('upgrade');

    expect(insideEnforcementWorkspace($workspace, fn (): ?int => $website->refresh()->publishedVersion?->number))->toBe(2);
});

it('marks premium themes, refuses them without templates.premium, and keeps a website already on one', function (): void {
    enforcementPremiumModern();
    $workspace = Workspace::factory()->create();
    $website = insideEnforcementWorkspace($workspace, fn (): Website => Website::factory()->create());

    $this->actingAs($workspace->owner)
        ->get(route('websites.themes', $website))
        ->assertOk()
        ->assertSee('data-premium-theme', false)
        ->assertSeeText(__('websites.themes_page.locked'));

    $this->put(route('websites.theme.update', $website), ['theme' => 'modern'])
        ->assertRedirect(route('websites.themes', $website))
        ->assertSessionHas('upgrade', 'templates.premium');

    expect(insideEnforcementWorkspace($workspace, fn (): string => $website->refresh()->template_key))->toBe('minimal');

    $website->forceFill(['template_key' => 'modern'])->save();

    $this->put(route('websites.theme.update', $website), ['theme' => 'modern'])->assertRedirect(route('websites.show', $website));
    $this->get(route('websites.preview', $website))->assertOk();
});

it('lets a plan with templates.premium choose a premium theme', function (): void {
    enforcementPremiumModern();
    $workspace = Workspace::factory()->create();
    $website = insideEnforcementWorkspace($workspace, function (): Website {
        Subscription::factory()->create();

        return Website::factory()->create();
    });

    $this->actingAs($workspace->owner)
        ->put(route('websites.theme.update', $website), ['theme' => 'modern'])
        ->assertRedirect(route('websites.show', $website));

    expect(insideEnforcementWorkspace($workspace, fn (): string => $website->refresh()->template_key))->toBe('modern');
});

it('marks no theme premium until the founder decides', function (): void {
    expect(collect(Themes::all())->filter->premium)->toBeEmpty();
});

it('shows the "Made with Tawasol" badge on the free plan and drops it when the plan removes it', function (): void {
    $workspace = Workspace::factory()->create();
    enforcementPublishedSara($workspace);
    $page = route('sites.page', ['site' => 'sara']);

    $this->get($page)->assertOk()->assertSee('data-made-with', false)->assertSeeText(__('site.made_with_badge', [], 'ar'));

    insideEnforcementWorkspace($workspace, fn (): Subscription => app(SubscriptionLifecycle::class)->applyPeriod(Plan::query()->where('key', 'pro')->sole(), 1, BillingMode::Prepaid, 'EGP', 'manual'));

    $this->get($page)->assertOk()->assertDontSee('data-made-with', false);
});

it('shows the upgrade prompt when the export is not part of the plan', function (): void {
    $workspace = Workspace::factory()->create();

    $this->actingAs($workspace->owner)
        ->followingRedirects()
        ->get(route('exports.show', 'contacts'))
        ->assertOk()
        ->assertSee('data-upgrade-prompt="crm.export"', false)
        ->assertSeeText(__('billing.upgrade.features.crm_export', ['plan' => 'Free']));
});

it('meters websites, published websites and storage on the settings and billing pages', function (): void {
    $workspace = Workspace::factory()->create();
    insideEnforcementWorkspace($workspace, function (): void {
        enforcementLiveWebsite();
        Website::factory()->create();
        Subscription::factory()->create();
    });

    foreach ([route('settings.storage'), route('billing.index')] as $page) {
        $this->actingAs($workspace->owner)
            ->get($page)
            ->assertOk()
            ->assertSee('data-usage-card', false)
            ->assertSeeText(__('billing.meters.websites_max.used', ['used' => '2', 'limit' => '3']))
            ->assertSeeText(__('billing.meters.websites_published_max.used', ['used' => '1', 'limit' => '3']))
            ->assertSeeText(__('billing.meters.storage_mb.used', ['used' => '0', 'limit' => '2,048']));
    }
});
