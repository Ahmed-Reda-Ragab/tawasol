<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Contracts\WebsiteModeration;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;

function sitemapWebsite(string $slug, bool $index = true): Website
{
    $workspace = enterWorkspace();
    ProfessionalProfile::factory()->create();
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $website = app(CreateWebsite::class)->handle($slug, app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
    $website->update(['slug' => $slug, 'seo' => [...(array) $website->seo, 'index' => $index]]);
    app(PublishWebsite::class)->handle($website, $workspace->owner);

    return $website;
}

it('names the sitemap in robots.txt, without cookies', function (): void {
    $response = $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'));

    expect($response->headers->getCookies())->toBe([]);
});

it('lists Tawasol\'s pages and the websites that may be indexed, in each language', function (): void {
    $home = SiteAddress::url(sitemapWebsite('open-site')->slug);
    $hidden = SiteAddress::url(sitemapWebsite('hidden-site', index: false)->slug);
    $suspended = sitemapWebsite('bad-site');
    app(WebsiteModeration::class)->suspend($suspended->id, 'Phishing', 'Write to us');

    $response = $this->get('/sitemap.xml')->assertOk()
        ->assertSee('<loc>'.route('pricing').'</loc>', false)
        ->assertSee('<loc>'.route('help.show', 'getting-started').'</loc>', false)
        ->assertDontSee($hidden)
        ->assertDontSee('bad-site');

    expect(simplexml_load_string((string) $response->getContent()))->not->toBeFalse();

    if (SiteAddress::usesSubdomains()) {
        $response->assertDontSee($home);
    } else {
        $response->assertSee("<loc>{$home}</loc>", false)->assertSee("<loc>{$home}/en</loc>", false);
    }
});
