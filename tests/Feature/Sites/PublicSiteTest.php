<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Actions\UpdateProfile;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Actions\UpdateWebsiteSeo;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\PublicSitePage;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Http\Origin;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->home = route('sites.page', ['site' => 'sara']);
    $this->english = route('sites.page', ['site' => 'sara', 'locale' => 'en']);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inPublicSiteWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset at the address "sara", with a profile and one
 * service, built with the actions (no dashboard request), then published by its owner
 * unless $publish is false. $arrange runs on the draft first, inside the workspace.
 *
 * @param  (Closure(Website): mixed)|null  $arrange
 */
function publicSiteWebsite(string $languages = 'ar_en', ?Closure $arrange = null, bool $publish = true): Website
{
    return inPublicSiteWorkspace(function () use ($languages, $arrange, $publish): Website {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);

        $preset = app(PresetRegistry::class)->find('freelancer');
        $website = app(CreateWebsite::class)->handle('Studio Sara', $preset, SiteLanguages::from($languages)->locales());
        $website->update(['slug' => 'sara']);

        if ($arrange !== null) {
            $arrange($website);
        }

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

/**
 * The page's JSON-LD graph (SiteSeo), decoded.
 *
 * @return array<string, mixed>
 */
function publicSiteJsonLd(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $scripts);

    foreach ($scripts[1] as $script) {
        $data = json_decode($script, true);

        if (is_array($data) && isset($data['@graph'])) {
            return $data;
        }
    }

    return [];
}

/**
 * Publishes the website's draft again.
 */
function publicSiteRepublish(Website $website): void
{
    inPublicSiteWorkspace(fn (): mixed => app(PublishWebsite::class)->handle($website, test()->workspace->owner));
}

/**
 * Sets the hero title of the website's draft, in Arabic.
 */
function publicSiteHeroTitle(Website $website, string $title): void
{
    inPublicSiteWorkspace(function () use ($website, $title): void {
        $hero = $website->sections()->where('type', 'hero')->sole();
        $hero->update(['content' => [...$hero->content, 'ar' => [...$hero->contentFor('ar'), 'title' => $title]]]);
    });
}

it('serves the published website in each of its languages', function (string $page, string $lang, string $dir, array $words, string $ogLocale): void {
    publicSiteWebsite();

    $this->get($this->{$page})
        ->assertOk()
        ->assertSee('<html lang="'.$lang.'" dir="'.$dir.'">', false)
        ->assertSeeInOrder($words)
        ->assertSee('<link rel="canonical" href="'.$this->{$page}.'">', false)
        ->assertSee('<link rel="alternate" hreflang="ar" href="'.$this->home.'">', false)
        ->assertSee('<link rel="alternate" hreflang="en" href="'.$this->english.'">', false)
        ->assertSee('<link rel="alternate" hreflang="x-default" href="'.$this->home.'">', false)
        ->assertSee('<meta property="og:locale" content="'.$ogLocale.'">', false)
        ->assertSee('<meta name="robots" content="index, follow">', false);
})->with([
    'Arabic at the root' => ['home', 'ar', 'rtl', ['سارة منصور', 'English', 'تصميم شعار'], 'ar_AR'],
    'English at /en' => ['english', 'en', 'ltr', ['Sara Mansour', 'العربية', 'Logo design'], 'en_US'],
]);

it('links each language to the other one', function (): void {
    publicSiteWebsite();

    $this->get($this->home)->assertSee('href="'.$this->english.'"', false);
    $this->get($this->english)->assertSee('href="'.$this->home.'"', false);
});

it('draws the page chrome saved for the published theme', function (): void {
    publicSiteWebsite(arrange: fn (Website $website): bool => $website->update(['theme' => [$website->template_key => ['header' => 'minimal', 'sticky_header' => false, 'footer' => 'columns', 'buttons' => 'pill']]]));

    $this->get($this->home)
        ->assertOk()
        ->assertSee('data-header="minimal" data-header-sticky="off" data-buttons="pill"', false)
        ->assertSee('data-site-footer="columns"', false)
        ->assertSee('data-menu-button', false);
});

it('describes the website to search engines and social networks', function (): void {
    publicSiteWebsite('ar');

    $this->get($this->home)
        ->assertOk()
        ->assertSee('<title>سارة منصور — مصممة هويات بصرية</title>', false)
        ->assertSee('<meta name="description" content="أساعد الشركات الناشئة على بناء هوية بصرية واضحة ومتسقة.">', false)
        ->assertSee('<meta property="og:title" content="سارة منصور — مصممة هويات بصرية">', false)
        ->assertSee('<meta property="og:url" content="'.$this->home.'">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"Person","@id":"'.$this->home.'#person","name":"سارة منصور","jobTitle":"مصممة هويات بصرية"', false)
        ->assertDontSee('hreflang', false);
});

it('moves the default language to the root', function (): void {
    publicSiteWebsite();

    $this->get($this->home.'/ar')->assertStatus(301)->assertRedirect($this->home);
});

it('does not serve a language the website does not have', function (string $path): void {
    publicSiteWebsite('ar');

    $this->get($this->home.$path)
        ->assertNotFound()
        ->assertSee(__('site.status.not_found.title', [], 'ar'))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['/en', '/fr', '/en/about']);

it('keeps no session: no cookie is set, even for a visitor who sends one', function (): void {
    publicSiteWebsite();

    $response = $this->withCookie('laravel_session', 'stolen')->get($this->home);

    $response->assertOk()->assertHeaderMissing('Set-Cookie');
    expect($response->headers->getCookies())->toBe([]);
    $this->get($this->home.'/login')->assertNotFound()->assertHeaderMissing('Set-Cookie');
});

it('sends the security headers and lets browsers cache the page for a minute', function (): void {
    publicSiteWebsite();

    $response = $this->get($this->home);

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Frame-Options', 'DENY');
    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=60')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("default-src 'none'")->toContain("frame-ancestors 'none'")
        ->and($response->headers->get('ETag'))->not->toBeEmpty();

    $this->get($this->home, ['If-None-Match' => (string) $response->headers->get('ETag')])->assertStatus(304);
});

it('links the theme stylesheet with an absolute URL on the website host', function (): void {
    publicSiteWebsite();

    preg_match('/<link rel="stylesheet" href="([^"]+)"/', (string) $this->get($this->home)->getContent(), $stylesheet);

    expect($stylesheet[1] ?? null)->toStartWith(Origin::of($this->home).'/build/assets/')->toEndWith('.css');
});

it('serves the published version, never the draft', function (): void {
    $website = publicSiteWebsite();
    publicSiteHeroTitle($website, 'عنوان لم يُنشر');

    $this->get($this->home)->assertOk()->assertSee('سارة منصور')->assertDontSee('عنوان لم يُنشر');

    publicSiteRepublish($website);

    $this->get($this->home)->assertOk()->assertSee('عنوان لم يُنشر');
});

it('serves the page from the cache until the profile changes', function (): void {
    publicSiteWebsite();
    $this->get($this->home)->assertSee('سارة منصور');

    $profile = inPublicSiteWorkspace(function (): ProfessionalProfile {
        $profile = ProfessionalProfile::query()->sole();
        $profile->update(['name' => ['ar' => 'ليلى حسن', 'en' => 'Laila Hassan']]);

        return $profile;
    });

    $this->get($this->home)->assertSee('سارة منصور')->assertDontSee('ليلى حسن');

    inPublicSiteWorkspace(fn (): ProfessionalProfile => app(UpdateProfile::class)->handle($profile, [
        'name' => ['ar' => 'ليلى حسن', 'en' => 'Laila Hassan'],
        'headline' => ['ar' => 'مصممة هويات بصرية', 'en' => 'Brand identity designer'],
    ]));

    $this->get($this->home)->assertSee('ليلى حسن');
});

it('keys the cache by version, so publishing again shows at once', function (): void {
    $website = publicSiteWebsite();
    $this->get($this->home)->assertOk();
    publicSiteHeroTitle($website, 'العنوان الجديد');

    $this->get($this->home)->assertDontSee('العنوان الجديد');

    publicSiteRepublish($website);

    $this->get($this->home)->assertSee('العنوان الجديد');
});

it('shows a page of its own when there is no website to show', function (Closure $arrange, string $host, int $status, string $state, string $lang): void {
    $arrange();

    $this->get(str_replace('//sara.', '//'.$host.'.', $this->home), ['Accept-Language' => 'en'])
        ->assertStatus($status)
        ->assertSee('<html lang="'.$lang.'"', false)
        ->assertSee(__('site.status.'.$state.'.title', [], $lang))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeaderMissing('Set-Cookie');
})->with([
    'an unknown address' => [fn (): null => null, 'nobody', 404, 'not_found', 'en'],
    'an address that cannot exist' => [fn (): null => null, 'x', 404, 'not_found', 'en'],
    'a website never published' => [fn (): Website => publicSiteWebsite(publish: false), 'sara', 404, 'not_published', 'ar'],
    'a website taken offline' => [fn (): mixed => inPublicSiteWorkspace(fn (): mixed => app(UnpublishWebsite::class)->handle(publicSiteWebsite())), 'sara', 404, 'not_published', 'ar'],
    'a suspended website' => [fn (): bool => publicSiteWebsite()->forceFill(['status' => WebsiteStatus::Suspended])->save(), 'sara', 410, 'unavailable', 'ar'],
]);

it('lets search engines crawl a live website and points them to its sitemap', function (): void {
    publicSiteWebsite();

    $this->get($this->home.'/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertContent("User-agent: *\nDisallow:\n\nSitemap: {$this->home}/sitemap.xml\n");

    $this->get($this->home.'/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSeeInOrder([
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<loc>'.$this->home.'</loc>',
            '<xhtml:link rel="alternate" hreflang="en" href="'.$this->english.'"/>',
            '<loc>'.$this->english.'</loc>',
        ], false);
});

it('keeps a website out of search results when its owner turns indexing off', function (): void {
    publicSiteWebsite('ar_en', fn (Website $website): bool => $website->update(['seo' => [...$website->seo, 'index' => false]]));

    $this->get($this->home)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    $this->get($this->home.'/robots.txt')->assertContent("User-agent: *\nDisallow:\n");
    $this->get($this->home.'/sitemap.xml')->assertNotFound();
});

it('keeps crawlers away from an address with no website online', function (): void {
    publicSiteWebsite(publish: false);

    $this->get($this->home.'/robots.txt')->assertOk()->assertContent("User-agent: *\nDisallow: /\n");
    $this->get($this->home.'/sitemap.xml')->assertNotFound();
});

it('escapes what the owner wrote in the head and in the structured data', function (): void {
    $attack = '"><script>alert(1)</script>';

    publicSiteWebsite('ar', function (Website $website) use ($attack): void {
        ProfessionalProfile::query()->sole()->update(['name' => ['ar' => 'Sara'.$attack]]);
        $website->update(['seo' => [...$website->seo, 'title' => ['ar' => 'Sara'.$attack], 'description' => ['ar' => $attack]]]);
    });

    $this->get($this->home)
        ->assertOk()
        ->assertDontSee('<script>alert(1)', false)
        ->assertSee('<title>Sara&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;</title>', false)
        ->assertSee('<meta name="description" content="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;">', false)
        ->assertSee('"name":"Sara\u0022\u003E\u003Cscript\u003Ealert(1)\u003C/script\u003E"', false);
});

it('names every language of the website in the head, and only those', function (string $languages, string $lang, array $links): void {
    publicSiteWebsite($languages);

    $html = (string) $this->get($this->home)->assertOk()->assertSee('<html lang="'.$lang.'"', false)->getContent();
    preg_match_all('/<link rel="alternate" hreflang="([^"]+)" href="([^"]+)">/', $html, $found, PREG_SET_ORDER);

    expect(array_map(static fn (array $link): array => [$link[1], $link[2]], $found))
        ->toBe(array_map(fn (array $link): array => [$link[0], $this->home.$link[1]], $links));
})->with([
    'Arabic only' => ['ar', 'ar', []],
    'English only' => ['en', 'en', []],
    'Arabic, then English' => ['ar_en', 'ar', [['ar', ''], ['en', '/en'], ['x-default', '']]],
    'English, then Arabic' => ['en_ar', 'en', [['en', ''], ['ar', '/ar'], ['x-default', '']]],
]);

it('lists every language of the website in its sitemap, with x-default', function (string $languages, array $paths): void {
    publicSiteWebsite($languages);

    $xml = (string) $this->get($this->home.'/sitemap.xml')->assertOk()->getContent();
    preg_match_all('/<loc>([^<]+)<\/loc>/', $xml, $locs);
    $count = count($paths);

    expect($locs[1])->toBe(array_map(fn (string $path): string => $this->home.$path, $paths))
        ->and(substr_count($xml, '<xhtml:link '))->toBe($count > 1 ? $count * ($count + 1) : 0)
        ->and(substr_count($xml, '<xhtml:link rel="alternate" hreflang="x-default" href="'.$this->home.'"/>'))->toBe($count > 1 ? $count : 0);
})->with([
    'Arabic only' => ['ar', ['']],
    'English only' => ['en', ['']],
    'Arabic, then English' => ['ar_en', ['', '/en']],
    'English, then Arabic' => ['en_ar', ['', '/ar']],
]);

it('serves an English-only website at the root and nothing in Arabic', function (): void {
    publicSiteWebsite('en');

    $this->get($this->home)->assertOk()->assertSee('<html lang="en" dir="ltr">', false)->assertSee('Sara Mansour');
    $this->get($this->english)->assertStatus(301)->assertRedirect($this->home);
    $this->get($this->home.'/ar')->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('switches language from the header, to the same page in the other language', function (string $page, string $other, string $lang, string $dir): void {
    publicSiteWebsite();

    $html = (string) $this->get($this->{$page})->assertOk()->getContent();

    expect(preg_match('/<a\s+href="'.preg_quote($this->{$other}, '/').'"\s+hreflang="'.$lang.'"\s+lang="'.$lang.'"\s+dir="'.$dir.'"\s+data-language-link/', $html))->toBe(1)
        ->and(strpos($html, 'data-language-link'))->toBeLessThan(strpos($html, '<main'));
})->with([
    'from Arabic' => ['home', 'english', 'en', 'ltr'],
    'from English' => ['english', 'home', 'ar', 'rtl'],
]);

it('caches each language of the page on its own', function (): void {
    $website = publicSiteWebsite();
    $key = fn (Locale $locale): string => app(PublicSitePage::class)->cacheKey($website, 1, $locale, (int) $this->workspace->fresh()->content_version, Request::create($this->home));

    $this->get($this->home)->assertOk();
    $this->get($this->english)->assertOk();

    expect($key(Locale::Arabic))->not->toBe($key(Locale::English))
        ->and(Cache::get($key(Locale::Arabic)))->toContain('<html lang="ar" dir="rtl">', 'سارة منصور')
        ->and(Cache::get($key(Locale::English)))->toContain('<html lang="en" dir="ltr">', 'Sara Mansour');

    $this->get($this->english)->assertOk()->assertSee('<html lang="en" dir="ltr">', false);
    $this->get($this->home)->assertOk()->assertSee('<html lang="ar" dir="rtl">', false);
});

it('keeps crawlers away from a suspended website', function (): void {
    publicSiteWebsite()->forceFill(['status' => WebsiteStatus::Suspended])->save();

    $this->get($this->home.'/robots.txt')->assertOk()->assertContent("User-agent: *\nDisallow: /\n");
    $this->get($this->home.'/sitemap.xml')->assertNotFound();
});

it('prints the site icon and the Search Console code of the published settings', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $image = null;

    publicSiteWebsite('ar', function (Website $website) use (&$image): void {
        $image = app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('logo.png', 256, 256));
        app(UpdateWebsiteSeo::class)->handle($website, [...$website->seo, 'favicon' => (string) $image->uuid, 'google_site_verification' => 'aB3-dE_9xYz']);
    });

    $base = Storage::disk('public')->url("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-");

    $this->get($this->home)
        ->assertOk()
        ->assertSee('<link rel="icon" type="image/png" sizes="32x32" href="'.$base.'favicon-32.png">', false)
        ->assertSee('<link rel="apple-touch-icon" type="image/png" sizes="180x180" href="'.$base.'favicon-180.png">', false)
        ->assertSee('<meta name="google-site-verification" content="aB3-dE_9xYz">', false);
});

it('leaves out a site icon still being made, and does not cache the page without it', function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $website = publicSiteWebsite('ar', function (Website $website): void {
        $image = app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('logo.png', 256, 256));
        Queue::fake();
        app(UpdateWebsiteSeo::class)->handle($website, [...$website->seo, 'favicon' => (string) $image->uuid]);
    });
    $key = app(PublicSitePage::class)->cacheKey($website, 1, Locale::Arabic, (int) $this->workspace->fresh()->content_version, Request::create($this->home));

    $this->get($this->home)->assertOk()->assertDontSee('rel="icon"', false)->assertDontSee('apple-touch-icon', false);

    expect(Cache::get($key))->toBeNull();
});

it('never prints a verification code that is not one', function (): void {
    publicSiteWebsite('ar', fn (Website $website): bool => $website->update(['seo' => [...$website->seo, 'google_site_verification' => '"><script>alert(1)</script>']]));

    $this->get($this->home)->assertOk()->assertDontSee('google-site-verification', false)->assertDontSee('<script>alert(1)', false);
});

it('describes the business behind the website in its structured data, typed by its preset', function (string $preset, string $type): void {
    publicSiteWebsite('ar', fn (Website $website): bool => $website->update(['preset_key' => $preset]));

    $graph = collect(publicSiteJsonLd((string) $this->get($this->home)->assertOk()->getContent())['@graph'] ?? []);
    $business = $graph->firstWhere('@id', $this->home.'#business');

    expect($business)->toMatchArray([
        '@type' => $type,
        'name' => 'سارة منصور',
        'url' => $this->home,
        'telephone' => '+20 100 123 4567',
        'address' => 'القاهرة، مصر',
    ])
        ->and($graph->firstWhere('@type', 'WebSite')['publisher'])->toBe(['@id' => $this->home.'#business'])
        ->and($graph->firstWhere('@type', 'Person')['worksFor'])->toBe(['@id' => $this->home.'#business']);
})->with([
    'a freelancer' => ['freelancer', 'ProfessionalService'],
    'an IT company' => ['tech', 'ProfessionalService'],
    'a doctor' => ['doctor', 'Physician'],
    'a dental clinic' => ['dental-clinic', 'Physician'],
    'a lawyer' => ['lawyer', 'Attorney'],
    'an accountant' => ['accountant', 'AccountingService'],
]);

it('keeps a closing script tag in the profile name inside the structured data', function (): void {
    $name = 'Sara</script><script>alert(1)</script>';
    publicSiteWebsite('ar', fn (): bool => ProfessionalProfile::query()->sole()->update(['name' => ['ar' => $name]]));

    $html = (string) $this->get($this->home)->assertOk()->getContent();

    expect($html)->not->toContain('</script><script>alert(1)')
        ->toContain('"name":"Sara\u003C/script\u003E\u003Cscript\u003Ealert(1)\u003C/script\u003E"')
        ->and(collect(publicSiteJsonLd($html)['@graph'] ?? [])->firstWhere('@type', 'Person')['name'])->toBe($name);
});
