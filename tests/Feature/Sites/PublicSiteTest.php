<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Actions\UpdateProfile;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Enums\WebsiteStatus;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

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

    expect($stylesheet[1] ?? null)->toStartWith($this->home.'/build/assets/')->toEndWith('.css');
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
