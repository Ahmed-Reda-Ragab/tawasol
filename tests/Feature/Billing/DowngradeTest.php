<?php

declare(strict_types=1);

use App\Modules\Billing\Contracts\Entitlements;
use App\Modules\Billing\Enums\BillingMode;
use App\Modules\Billing\Enums\SubscriptionStatus;
use App\Modules\Billing\Mail\GraceStartedMail;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Models\PlanDowngrade;
use App\Modules\Billing\Models\PlanFeature;
use App\Modules\Billing\Models\Subscription;
use App\Modules\Billing\Services\PlanCatalog;
use App\Modules\Billing\Services\SubscriptionLifecycle;
use App\Modules\Crm\Models\Lead;
use App\Modules\Platform\Models\AdminAuditLog;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\DTOs\Forms\FormSchema;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Sites\Services\FormTokens;
use App\Modules\Sites\Services\PresetRegistry;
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
 * A website online since the given time, in the current workspace.
 */
function downgradeLiveWebsite(string $name, string $publishedAt): Website
{
    $website = Website::factory()->create(['name' => $name]);
    $version = new WebsiteVersion(['number' => 1, 'snapshot' => [], 'content_hash' => hash('sha256', $name), 'published_at' => $publishedAt]);
    $version->website_id = $website->id;
    $version->save();
    $website->forceFill(['status' => WebsiteStatus::Published, 'published_version_id' => $version->id, 'published_at' => $publishedAt])->save();

    return $website;
}

/**
 * A Business workspace whose prepaid month ended yesterday (in grace until 2027-03-07),
 * with three published websites: Alpha (oldest), Beta and Gamma (newest).
 *
 * @return array{workspace: Workspace, websites: array<string, Website>}
 */
function downgradeBusinessInGrace(): array
{
    $workspace = enterWorkspace();
    app(SubscriptionLifecycle::class)->applyPeriod(Plan::query()->where('key', 'business')->sole(), 1, BillingMode::Prepaid, 'EGP', 'manual');

    $websites = [
        'alpha' => downgradeLiveWebsite('Alpha', '2027-01-01 09:00:00'),
        'beta' => downgradeLiveWebsite('Beta', '2027-02-01 09:00:00'),
        'gamma' => downgradeLiveWebsite('Gamma', '2027-02-20 09:00:00'),
    ];

    Carbon::setTestNow('2027-04-01 10:00:01');
    test()->artisan('billing:advance')->assertSuccessful();

    return ['workspace' => $workspace, 'websites' => $websites];
}

/**
 * @return list<string>
 */
function downgradeLiveNames(): array
{
    return Website::query()->where('status', WebsiteStatus::Published)->orderBy('name')->pluck('name')->all();
}

it('tells the owner during grace which websites will be unpublished, and lets them choose', function (): void {
    ['workspace' => $workspace, 'websites' => $websites] = downgradeBusinessInGrace();

    Mail::assertQueued(GraceStartedMail::class, fn (GraceStartedMail $mail): bool => $mail->websitesOverLimit === 2 && $mail->fallbackPlan === 'free');
    expect(PlanDowngrade::query()->pending()->sole())
        ->from_plan->toBe('business')
        ->to_plan->toBe('free')
        ->enforce_at->toDateTimeString()->toBe('2027-04-08 10:00:00');

    $this->actingAs($workspace->owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('billing.published-websites.edit'));

    $this->get(route('billing.published-websites.edit'))
        ->assertOk()
        ->assertSeeText(['Alpha', 'Beta', 'Gamma'])
        ->assertSeeText(__('billing.downgrade.safe'));

    $this->put(route('billing.published-websites.update'), ['websites' => [$websites['alpha']->id]])
        ->assertRedirect(route('billing.published-websites.edit'))
        ->assertSessionHas('status', __('billing.downgrade.saved'));

    expect(PlanDowngrade::query()->sole()->keep_website_ids)->toBe([$websites['alpha']->id])
        ->and(AdminAuditLog::query()->where('action', 'downgrade.websites_chosen')->sole()->actor_id)->toBe($workspace->owner->id)
        ->and(downgradeLiveNames())->toBe(['Alpha', 'Beta', 'Gamma']);
});

it('refuses to keep more websites than the new plan allows', function (): void {
    ['workspace' => $workspace, 'websites' => $websites] = downgradeBusinessInGrace();

    $this->actingAs($workspace->owner)
        ->from(route('billing.published-websites.edit'))
        ->put(route('billing.published-websites.update'), ['websites' => [$websites['alpha']->id, $websites['beta']->id]])
        ->assertRedirect(route('billing.published-websites.edit'))
        ->assertSessionHasErrors(['websites' => __('billing.refused.too_many_websites')]);

    expect(PlanDowngrade::query()->sole()->chosen_at)->toBeNull();
});

it('ignores another workspace\'s websites in the choice, and never unpublishes them', function (): void {
    ['workspace' => $workspace] = downgradeBusinessInGrace();
    $foreign = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), fn (): Website => downgradeLiveWebsite('Foreign', '2027-01-01 09:00:00'));

    $this->actingAs($workspace->owner)
        ->put(route('billing.published-websites.update'), ['websites' => [$foreign->id]])
        ->assertRedirect(route('billing.published-websites.edit'))
        ->assertSessionHasNoErrors();

    expect(PlanDowngrade::query()->sole()->keep_website_ids)->toBe([]);

    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Gamma'])
        ->and(Website::withoutWorkspaceScope()->findOrFail($foreign->id)->status)->toBe(WebsiteStatus::Published);
});

it('keeps the owner\'s choice published after grace and unpublishes the rest, deleting nothing', function (): void {
    ['workspace' => $workspace, 'websites' => $websites] = downgradeBusinessInGrace();
    $this->actingAs($workspace->owner)->put(route('billing.published-websites.update'), ['websites' => [$websites['alpha']->id]]);

    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Alpha'])
        ->and(Website::query()->count())->toBe(3)
        ->and($websites['gamma']->refresh()->status)->toBe(WebsiteStatus::Unpublished)
        ->and($websites['gamma']->published_version_id)->not->toBeNull()
        ->and(PlanDowngrade::query()->sole())
        ->unpublished_count->toBe(2)
        ->enforced_at->not->toBeNull()
        ->and(AdminAuditLog::query()->where('action', 'downgrade.enforced')->sole()->meta)->toMatchArray(['unpublished' => 2, 'chosen' => true]);
});

it('keeps the most recently published when the owner did not choose', function (): void {
    downgradeBusinessInGrace();

    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Gamma'])
        ->and(Website::query()->count())->toBe(3);
});

it('unpublishes nothing when the owner renews during grace', function (): void {
    downgradeBusinessInGrace();

    app(SubscriptionLifecycle::class)->applyPeriod(Plan::query()->where('key', 'business')->sole(), 1, BillingMode::Prepaid, 'EGP', 'manual');
    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Alpha', 'Beta', 'Gamma'])
        ->and(PlanDowngrade::query()->sole()->canceled_at)->not->toBeNull();
});

it('gives the owner seven days to choose when a canceled plan ends without grace', function (): void {
    $workspace = enterWorkspace();
    $subscription = Subscription::factory()->onPlan('business')->recurring()->create(['current_period_end' => now()->addDays(2)]);
    downgradeLiveWebsite('Alpha', '2027-01-01 09:00:00');
    downgradeLiveWebsite('Beta', '2027-02-01 09:00:00');
    app(SubscriptionLifecycle::class)->cancel($subscription, (int) $workspace->owner->id);

    Carbon::setTestNow('2027-03-03 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Alpha', 'Beta'])
        ->and(PlanDowngrade::query()->pending()->sole()->enforce_at->toDateTimeString())->toBe('2027-03-10 10:00:01');

    Carbon::setTestNow('2027-03-10 10:00:02');
    $this->artisan('billing:advance')->assertSuccessful();

    expect(downgradeLiveNames())->toBe(['Beta']);
});

it('still takes leads on a published site of an expired, over-limit workspace, and keeps them readable', function (): void {
    config(['services.turnstile.site_key' => null, 'services.turnstile.secret' => null]);
    $workspace = enterWorkspace(Workspace::factory()->create(['default_locale' => 'ar']));
    app(SubscriptionLifecycle::class)->applyPeriod(Plan::query()->where('key', 'business')->sole(), 1, BillingMode::Prepaid, 'EGP', 'manual');
    downgradeLiveWebsite('Alpha', '2027-01-01 09:00:00');
    downgradeLiveWebsite('Beta', '2027-02-01 09:00:00');
    ProfessionalProfile::factory()->create(['public_phone' => '01001234567']);
    $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar')->locales());
    $website->update(['slug' => 'sara']);
    app(PublishWebsite::class)->handle($website, $workspace->owner);
    $section = PageSection::query()->where('website_id', $website->id)->where('type', 'contact')->sole();

    Carbon::setTestNow('2027-04-01 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();
    Carbon::setTestNow('2027-04-08 10:00:01');
    $this->artisan('billing:advance')->assertSuccessful();
    config(['plans.plans.free.limits' => [...config('plans.plans.free.limits'), 'storage.mb' => 0]]);
    PlanFeature::query()->whereRelation('plan', 'key', 'free')->where('key', 'storage.mb')->update(['value' => 0]);
    app(PlanCatalog::class)->flush();

    $plan = app(Entitlements::class)->for($workspace->toContext());
    expect(Subscription::query()->sole()->status)->toBe(SubscriptionStatus::Expired)
        ->and($plan->plan)->toBe('free')
        ->and($plan->isOver('websites.max'))->toBeTrue()
        ->and($plan->remaining('storage.mb'))->toBe(0)
        ->and(downgradeLiveNames())->toBe(['Studio Sara']);

    $inbox = route('leads.index');
    app(CurrentWorkspace::class)->forget();

    $this->withHeader('Accept', 'application/json')
        ->post(route('sites.forms.store', ['site' => 'sara']), [
            FormSchema::SECTION_INPUT => $section->id,
            FormSchema::LOCALE_INPUT => 'ar',
            FormSchema::TOKEN_INPUT => app(FormTokens::class)->issue($website->id, $section->id, now()->getTimestamp() - 10),
            FormSchema::HONEYPOT_INPUT => '',
            'name' => 'سارة أحمد',
            'email' => 'sara@example.com',
            'phone' => '01012345678',
            'message' => 'أرغب في حجز استشارة.',
        ])
        ->assertOk()
        ->assertJson(['ok' => true]);

    $lead = Lead::withoutWorkspaceScope()->sole();

    enterWorkspace($workspace);
    $this->actingAs($workspace->owner)->get($inbox)->assertOk()->assertSeeText('سارة أحمد');
    $this->get(route('leads.show', $lead))->assertOk()->assertSeeText('أرغب في حجز استشارة.');
});
