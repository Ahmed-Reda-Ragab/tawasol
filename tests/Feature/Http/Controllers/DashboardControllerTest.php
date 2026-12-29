<?php

declare(strict_types=1);

use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Analytics\Models\ProductEvent;
use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Catalog\Models\Service;
use App\Modules\Crm\Enums\LeadStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Lead;
use App\Modules\Notifications\Models\NotificationChannel;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsiteVersion;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inDashboardWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * Signs in as the English-speaking owner of a new workspace.
 */
function dashboardOwner(): Workspace
{
    test()->workspace = Workspace::factory()->create(['name' => 'Studio Mona']);
    test()->workspace->owner->forceFill(['name' => 'Mona', 'locale' => 'en'])->save();
    test()->actingAs(test()->workspace->owner);

    return test()->workspace;
}

/**
 * A website visitors can see now, with a published version.
 */
function dashboardLiveWebsite(string $name = 'Studio Sara'): Website
{
    return inDashboardWorkspace(function () use ($name): Website {
        $website = Website::factory()->create(['name' => $name]);
        $version = WebsiteVersion::factory()->create(['website_id' => $website->id]);
        $website->forceFill(['status' => WebsiteStatus::Published, 'published_version_id' => $version->id, 'published_at' => now()])->save();

        return $website;
    });
}

/**
 * Whether the checklist step is shown done (true), to do (false) or not at all (null).
 *
 * @param  TestResponse<Response>  $response
 */
function dashboardStepDone(TestResponse $response, string $step): ?bool
{
    if (preg_match('/data-step="'.$step.'"\s+data-done="(true|false)"/', (string) $response->getContent(), $match) !== 1) {
        return null;
    }

    return $match[1] === 'true';
}

it('greets the owner inside their workspace in their language', function (string $locale, string $greeting, string $newLeads): void {
    $workspace = Workspace::factory()->create(['name' => 'Studio Mona']);
    $owner = $workspace->owner;
    $owner->forceFill(['name' => 'Mona', 'locale' => $locale])->save();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText($greeting)
        ->assertSeeText('Studio Mona')
        ->assertSeeText($newLeads)
        ->assertSee('aria-current="page"', false);
})->with([
    'Arabic' => ['ar', 'أهلًا، Mona', 'العملاء المحتملون الجدد'],
    'English' => ['en', 'Welcome, Mona', 'New leads'],
]);

it('keeps guests out of the dashboard', function (): void {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('sends signed-in users from the home page to their dashboard', function (): void {
    $this->actingAs(Workspace::factory()->create()->owner)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

it('shows a new workspace its empty states and the wizard inside the checklist', function (): void {
    dashboardOwner();

    $response = $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText(__('onboarding.dashboard.title'))
        ->assertSeeText('0 of 4 steps done')
        ->assertSeeText('No new leads.')
        ->assertSeeText('No follow-ups due.')
        ->assertSeeText('You have no website yet.');

    expect(substr_count((string) $response->getContent(), route('onboarding.index')))->toBeGreaterThanOrEqual(2)
        ->and(dashboardStepDone($response, 'publish'))->toBeFalse()
        ->and(dashboardStepDone($response, 'share'))->toBeFalse()
        ->and(dashboardStepDone($response, 'telegram'))->toBeFalse()
        ->and(dashboardStepDone($response, 'services'))->toBeFalse();
});

it('ticks each step of the checklist from the workspace\'s data', function (): void {
    dashboardOwner();
    $website = dashboardLiveWebsite();
    inDashboardWorkspace(fn () => Service::factory()->create());

    $response = $this->get(route('dashboard'))->assertOk()->assertSeeText('2 of 4 steps done');

    expect(dashboardStepDone($response, 'publish'))->toBeTrue()
        ->and(dashboardStepDone($response, 'share'))->toBeFalse()
        ->and(dashboardStepDone($response, 'telegram'))->toBeFalse()
        ->and(dashboardStepDone($response, 'services'))->toBeTrue();
    $response->assertSee('href="'.route('websites.show', $website).'#share-kit"', false)
        ->assertSee('href="'.route('settings.notifications').'"', false);

    inDashboardWorkspace(fn () => NotificationChannel::factory()->telegram()->create(['user_id' => $this->workspace->owner_id]));
    ProductEvent::factory()->create(['workspace_id' => $this->workspace->id, 'name' => ProductEvents::SHARE_KIT_USED]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSeeText('steps done')
        ->assertDontSee('data-step=', false);
});

it('counts a website that had visitors as shared, but not a disconnected Telegram as connected', function (): void {
    dashboardOwner();
    $website = dashboardLiveWebsite();
    inDashboardWorkspace(function () use ($website): void {
        SiteDailyStat::factory()->daysAgo(20)->create(['website_id' => $website->id]);
        NotificationChannel::factory()->telegram()->disabled()->create(['user_id' => $this->workspace->owner_id]);
    });
    ProductEvent::factory()->create(['workspace_id' => Workspace::factory()->create()->id, 'name' => ProductEvents::SHARE_KIT_USED]);

    $response = $this->get(route('dashboard'))->assertOk();

    expect(dashboardStepDone($response, 'share'))->toBeTrue()
        ->and(dashboardStepDone($response, 'telegram'))->toBeFalse();
});

it('shows the new leads, the latest five first, and this week\'s visits and leads', function (): void {
    dashboardOwner();
    $website = dashboardLiveWebsite();

    inDashboardWorkspace(function () use ($website): void {
        foreach (['Nour', 'Omar', 'Hala', 'Sami', 'Rana', 'Ziad'] as $hoursAgo => $name) {
            Lead::factory()->for(Contact::factory()->state(['name' => $name]))->create(['website_id' => $website->id, 'created_at' => now()->subHours($hoursAgo + 1)]);
        }

        Lead::factory()->for(Contact::factory()->state(['name' => 'Answered']))->withStatus(LeadStatus::Contacted)->create(['website_id' => $website->id]);
        Lead::factory()->for(Contact::factory()->state(['name' => 'Last month']))->withStatus(LeadStatus::Won)->create(['website_id' => $website->id, 'created_at' => now()->subDays(20)]);
        SiteDailyStat::factory()->create(['website_id' => $website->id, 'visits' => 30, 'unique_visitors' => 12]);
        SiteDailyStat::factory()->daysAgo(3)->create(['website_id' => $website->id, 'visits' => 12, 'unique_visitors' => 8]);
        SiteDailyStat::factory()->daysAgo(10)->create(['website_id' => $website->id, 'visits' => 500]);
    });

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['New leads', '6', 'Visits this week', '42', 'Leads this week', '7'])
        ->assertSeeInOrder(['Nour', 'Omar', 'Hala', 'Sami', 'Rana'])
        ->assertDontSeeText('Ziad')
        ->assertDontSeeText('Answered')
        ->assertSee('href="'.route('leads.index', ['status' => 'new']).'"', false)
        ->assertSeeInOrder(['Your websites this week', 'Studio Sara', 'Visits: 42 · Leads: 7'])
        ->assertSee('aria-label="Visits per day this week. 42 visits from 20 visitors this week."', false);
});

it('never shows another workspace\'s leads, visits or websites', function (): void {
    dashboardOwner();
    $other = Workspace::factory()->create();

    app(CurrentWorkspace::class)->runAs($other->toContext(), function (): void {
        $website = Website::factory()->create(['name' => 'Elsewhere Studio']);
        Lead::factory()->for(Contact::factory()->state(['name' => 'Hidden Person']))->create(['website_id' => $website->id]);
        SiteDailyStat::factory()->create(['website_id' => $website->id, 'visits' => 7319]);
    });

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSeeText('Elsewhere Studio')
        ->assertDontSeeText('Hidden Person')
        ->assertDontSeeText('7,319')
        ->assertSeeText('No new leads.');
});
