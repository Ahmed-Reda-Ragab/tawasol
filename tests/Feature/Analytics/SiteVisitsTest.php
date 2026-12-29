<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Analytics\Contracts\SiteVisits;
use App\Modules\Analytics\DTOs\VisitCounts;
use App\Modules\Analytics\Models\SiteDailyStat;
use App\Modules\Analytics\Services\VisitorFilter;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

const SITE_VISITS_BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->home = route('sites.page', ['site' => 'sara']);
    $this->english = route('sites.page', ['site' => 'sara', 'locale' => 'en']);
});

/**
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inSiteVisitsWorkspace(Closure $callback, ?Workspace $workspace = null): mixed
{
    return app(CurrentWorkspace::class)->runAs(($workspace ?? test()->workspace)->toContext(), $callback);
}

/**
 * A published Arabic and English website at "sara", built with the actions.
 */
function siteVisitsWebsite(): Website
{
    return inSiteVisitsWorkspace(function (): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create();

        $website = app(CreateWebsite::class)->handle('Studio Sara', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::ArabicAndEnglish->locales());
        $website->update(['slug' => 'sara']);
        app(PublishWebsite::class)->handle($website, test()->workspace->owner);

        return $website;
    });
}

/**
 * Opens a public page as a visitor's browser would.
 *
 * @param  array<string, string>  $headers
 */
function siteVisitsOpen(string $url, string $ip = '203.0.113.7', string $agent = SITE_VISITS_BROWSER, array $headers = []): void
{
    test()->withServerVariables(['REMOTE_ADDR' => $ip])
        ->withHeaders(['User-Agent' => $agent, ...$headers])
        ->get($url)
        ->assertOk();
}

/**
 * Every stored row, as plain values.
 *
 * @return list<array<string, mixed>>
 */
function siteVisitsRows(): array
{
    return SiteDailyStat::withoutWorkspaceScope()
        ->orderBy('date')->orderBy('locale')
        ->get()
        ->map(static fn (SiteDailyStat $stat): array => [
            'date' => $stat->date->toDateString(),
            'locale' => $stat->locale,
            'page_key' => $stat->page_key,
            'visits' => $stat->visits,
            'unique_visitors' => $stat->unique_visitors,
        ])
        ->all();
}

it('counts a view of a published page by day, page and language', function (): void {
    $website = siteVisitsWebsite();

    siteVisitsOpen($this->home);

    $stat = SiteDailyStat::withoutWorkspaceScope()->sole();

    expect($stat->workspace_id)->toBe($this->workspace->id)
        ->and($stat->website_id)->toBe($website->id)
        ->and($stat->date->toDateString())->toBe(now()->toDateString())
        ->and($stat->page_key)->toBe('home')
        ->and($stat->locale)->toBe('ar')
        ->and($stat->visits)->toBe(1)
        ->and($stat->unique_visitors)->toBe(1);
});

it('counts a returning visitor once a day, across the website\'s languages', function (): void {
    siteVisitsWebsite();

    siteVisitsOpen($this->home);
    siteVisitsOpen($this->home);
    siteVisitsOpen($this->english);
    siteVisitsOpen($this->home, ip: '198.51.100.20');
    siteVisitsOpen($this->home, agent: SITE_VISITS_BROWSER.' Edg/120.0');

    expect(siteVisitsRows())->toBe([
        ['date' => now()->toDateString(), 'locale' => 'ar', 'page_key' => 'home', 'visits' => 4, 'unique_visitors' => 3],
        ['date' => now()->toDateString(), 'locale' => 'en', 'page_key' => 'home', 'visits' => 1, 'unique_visitors' => 0],
    ]);
});

it('counts the same visitor again the next day, in a new row', function (): void {
    siteVisitsWebsite();

    siteVisitsOpen($this->home);
    $this->travel(1)->days();
    siteVisitsOpen($this->home);

    expect(siteVisitsRows())->toBe([
        ['date' => now()->subDay()->toDateString(), 'locale' => 'ar', 'page_key' => 'home', 'visits' => 1, 'unique_visitors' => 1],
        ['date' => now()->toDateString(), 'locale' => 'ar', 'page_key' => 'home', 'visits' => 1, 'unique_visitors' => 1],
    ]);
});

it('keeps no IP address or user agent, only the two counters', function (): void {
    siteVisitsWebsite();

    siteVisitsOpen($this->home, ip: '203.0.113.99');

    expect(array_keys(SiteDailyStat::withoutWorkspaceScope()->sole()->getAttributes()))
        ->toEqualCanonicalizing(['id', 'workspace_id', 'website_id', 'date', 'page_key', 'locale', 'visits', 'unique_visitors']);
});

it('does not count bots, link previews, prefetches or the owner coming from the dashboard', function (array $headers): void {
    siteVisitsWebsite();

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withHeaders(['User-Agent' => SITE_VISITS_BROWSER, ...$headers])
        ->get($this->home)
        ->assertOk();

    expect(SiteDailyStat::withoutWorkspaceScope()->exists())->toBeFalse();
})->with([
    'Googlebot' => [['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']],
    'Bingbot' => [['User-Agent' => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)']],
    'a WhatsApp link preview' => [['User-Agent' => 'WhatsApp/2.23.20.0 A']],
    'a Telegram link preview' => [['User-Agent' => 'TelegramBot (like TwitterBot)']],
    'Facebook' => [['User-Agent' => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)']],
    'an AI crawler' => [['User-Agent' => 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; GPTBot/1.2; +https://openai.com/gptbot)']],
    'a headless browser' => [['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36']],
    'curl' => [['User-Agent' => 'curl/8.4.0']],
    'no user agent' => [['User-Agent' => '']],
    'a Chrome prefetch' => [['Sec-Purpose' => 'prefetch']],
    'a Chrome prerender' => [['Sec-Purpose' => 'prefetch;prerender']],
    'an older prefetch' => [['Purpose' => 'prefetch']],
    'a Firefox prefetch' => [['X-Moz' => 'prefetch']],
    'the owner coming from the dashboard' => [['Referer' => 'http://localhost/websites']],
]);

it('counts a visitor who follows a link from elsewhere, or moves within the website', function (string $referrer): void {
    siteVisitsWebsite();

    siteVisitsOpen($this->home, headers: ['Referer' => $referrer]);

    expect(SiteDailyStat::withoutWorkspaceScope()->sole()->visits)->toBe(1);
})->with([
    'a search engine' => ['https://www.google.com/'],
    'the website itself' => [fn (): string => route('sites.page', ['site' => 'sara', 'locale' => 'en'])],
]);

it('does not count a HEAD request', function (): void {
    siteVisitsWebsite();

    $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER])->call('HEAD', $this->home)->assertOk();

    expect(SiteDailyStat::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('only counts pages that are online', function (): void {
    $website = siteVisitsWebsite();

    $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER])->get(route('sites.page', ['site' => 'nobody']))->assertNotFound();
    $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER])->get($this->home.'/fr')->assertNotFound();

    inSiteVisitsWorkspace(fn () => app(UnpublishWebsite::class)->handle($website));
    $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER])->get($this->home)->assertNotFound();

    expect(SiteDailyStat::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('counts a page the browser revalidates (304) as a view', function (): void {
    siteVisitsWebsite();

    $etag = $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER])->get($this->home)->headers->get('ETag');
    $this->withHeaders(['User-Agent' => SITE_VISITS_BROWSER, 'If-None-Match' => (string) $etag])->get($this->home)->assertStatus(304);

    expect(SiteDailyStat::withoutWorkspaceScope()->sole()->visits)->toBe(2);
});

it('never breaks the page when a count cannot be written', function (): void {
    Log::spy();
    $request = Request::create('/', 'GET', server: ['HTTP_USER_AGENT' => SITE_VISITS_BROWSER, 'REMOTE_ADDR' => '203.0.113.7']);

    app(SiteVisits::class)->record($request, 'no-such-workspace', 'no-such-website', 'home', Locale::Arabic);
    defer()->invoke();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => $message === 'Site visit not counted.')->once();
    expect(SiteDailyStat::withoutWorkspaceScope()->exists())->toBeFalse();
});

it('tells bots from browsers by their user agent', function (string $agent, bool $isBot): void {
    expect(app(VisitorFilter::class)->isBot($agent))->toBe($isBot);
})->with([
    'Safari on iPhone' => [SITE_VISITS_BROWSER, false],
    'Chrome on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36', false],
    'Firefox on Android' => ['Mozilla/5.0 (Android 14; Mobile; rv:121.0) Gecko/121.0 Firefox/121.0', false],
    'Samsung Internet' => ['Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/23.0 Chrome/115.0.0.0 Mobile Safari/537.36', false],
    'the Facebook app' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/440.0]', false],
    'Slack' => ['Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)', true],
    'Python' => ['python-requests/2.31.0', true],
    'Uptime monitor' => ['Mozilla/5.0+(compatible; UptimeRobot/2.0; http://www.uptimerobot.com/)', true],
]);

it('reads the workspace\'s visits back per day and per website', function (): void {
    $other = Workspace::factory()->create();

    [$first, $second] = inSiteVisitsWorkspace(function (): array {
        $first = Website::factory()->create();
        $second = Website::factory()->create();
        SiteDailyStat::factory()->create(['website_id' => $first->id, 'visits' => 5, 'unique_visitors' => 3]);
        SiteDailyStat::factory()->create(['website_id' => $first->id, 'locale' => 'en', 'visits' => 2, 'unique_visitors' => 1]);
        SiteDailyStat::factory()->daysAgo(2)->create(['website_id' => $first->id, 'visits' => 4, 'unique_visitors' => 4]);
        SiteDailyStat::factory()->daysAgo(1)->create(['website_id' => $second->id, 'visits' => 1, 'unique_visitors' => 1]);
        SiteDailyStat::factory()->daysAgo(9)->create(['website_id' => $second->id, 'visits' => 50, 'unique_visitors' => 40]);

        return [$first, $second];
    });
    inSiteVisitsWorkspace(fn () => SiteDailyStat::factory()->create(['visits' => 99]), $other);

    $today = CarbonImmutable::today();

    [$daily, $firstDaily, $byWebsite] = inSiteVisitsWorkspace(fn (): array => [
        app(SiteVisits::class)->daily($today->subDays(2), $today),
        app(SiteVisits::class)->daily($today->subDays(2), $today, $first->id),
        app(SiteVisits::class)->byWebsite($today->subDays(6), $today),
    ]);

    expect($daily)->toEqual([
        $today->subDays(2)->toDateString() => new VisitCounts(4, 4),
        $today->subDay()->toDateString() => new VisitCounts(1, 1),
        $today->toDateString() => new VisitCounts(7, 4),
    ])->and($firstDaily)->toEqual([
        $today->subDays(2)->toDateString() => new VisitCounts(4, 4),
        $today->subDay()->toDateString() => new VisitCounts,
        $today->toDateString() => new VisitCounts(7, 4),
    ])->and($byWebsite)->toEqual([
        $first->id => new VisitCounts(11, 8),
        $second->id => new VisitCounts(1, 1),
    ]);
});
