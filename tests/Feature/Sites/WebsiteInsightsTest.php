<?php

declare(strict_types=1);

use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Crm\Models\Lead;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create();
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inWebsiteInsightsWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website named "Studio Sara" with 9 visits from 5 visitors and 2 leads this week, and
 * older visits and leads that only the 30-day chart shows. Another website has its own.
 */
function websiteInsightsWebsite(): Website
{
    return inWebsiteInsightsWorkspace(function (): Website {
        $website = Website::factory()->create(['name' => 'Studio Sara']);
        $other = Website::factory()->create(['name' => 'Studio Omar']);

        SiteDailyStat::factory()->create(['website_id' => $website->id, 'visits' => 6, 'unique_visitors' => 3]);
        SiteDailyStat::factory()->daysAgo(6)->create(['website_id' => $website->id, 'locale' => 'en', 'visits' => 3, 'unique_visitors' => 2]);
        SiteDailyStat::factory()->daysAgo(12)->create(['website_id' => $website->id, 'visits' => 40, 'unique_visitors' => 30]);
        SiteDailyStat::factory()->create(['website_id' => $other->id, 'visits' => 70, 'unique_visitors' => 50]);

        Lead::factory()->state(['website_id' => $website->id])->create();
        Lead::factory()->state(['website_id' => $website->id])->create(['created_at' => now()->subDays(5)]);
        Lead::factory()->state(['website_id' => $website->id])->create(['created_at' => now()->subDays(12)]);
        Lead::factory()->state(['website_id' => $other->id])->count(4)->create();

        return $website;
    });
}

it('shows a website\'s visits and leads this week, and its last 30 days', function (): void {
    $website = websiteInsightsWebsite();

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSeeText('Visits and leads')
        ->assertSeeInOrder(['Visits', '9', 'Visitors', '5', 'Leads', '2'])
        ->assertSee('aria-label="Visits per day, last 30 days. 49 visits and 3 leads in the last 30 days."', false)
        ->assertSeeText('Show the numbers')
        ->assertSeeText(now()->locale('en')->isoFormat('dddd D MMMM'))
        ->assertSeeText('Visits are counted while your website is online.');
});

it('shows the same insights in Arabic', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'ar'])->save();
    $website = websiteInsightsWebsite();

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSeeText('الزيارات والعملاء المحتملون')
        ->assertSeeText('عرض الأرقام');
});

it('shows an empty week for a website nobody visited yet', function (): void {
    $website = inWebsiteInsightsWorkspace(fn (): Website => Website::factory()->create());

    $this->get(route('websites.show', $website))
        ->assertOk()
        ->assertSee('aria-label="Visits per day, last 30 days. 0 visits and 0 leads in the last 30 days."', false);
});

it('lists each website with its visits and leads this week', function (): void {
    websiteInsightsWebsite();

    $this->get(route('websites.index'))
        ->assertOk()
        ->assertSeeText('This week')
        ->assertSeeInOrder(['Studio Omar', 'Visits: 70 · Leads: 4', 'Studio Sara', 'Visits: 9 · Leads: 2']);
});
