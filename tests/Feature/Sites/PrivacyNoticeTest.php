<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\CreateWebsite;
use App\Modules\Sites\Actions\PublishWebsite;
use App\Modules\Sites\Actions\UnpublishWebsite;
use App\Modules\Sites\Enums\SiteLanguages;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\PresetRegistry;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
});

/**
 * A website from the Freelancer preset at "rana", in Arabic and English, published unless $publish is false.
 *
 * @param  array<string, mixed>  $profile
 */
function privacyNoticeWebsite(array $profile = [], bool $publish = true): Website
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), function () use ($profile, $publish): Website {
        ProfessionalProfile::factory()->create(['name' => ['ar' => 'رنا فؤاد', 'en' => 'Rana Fouad'], ...$profile]);
        Service::factory()->create();
        $website = app(CreateWebsite::class)->handle('Rana', app(PresetRegistry::class)->find('freelancer'), SiteLanguages::from('ar_en')->locales());
        $website->update(['slug' => 'rana']);

        if ($publish) {
            app(PublishWebsite::class)->handle($website, test()->workspace->owner);
        }

        return $website;
    });
}

function privacyNoticeUrl(string $path = ''): string
{
    return rtrim(SiteAddress::url('rana'), '/').$path;
}

it('puts a consent line under every form, naming the owner and linking the privacy notice in the page language', function (string $path, string $locale, string $owner): void {
    privacyNoticeWebsite();

    $this->get(privacyNoticeUrl($path))
        ->assertOk()
        ->assertSee('data-form-privacy', false)
        ->assertSeeText(__('forms.privacy_line', ['owner' => $owner], $locale))
        ->assertSee('href="'.route('sites.privacy', ['site' => 'rana', 'locale' => $locale], false).'"', false);
})->with([
    'Arabic' => ['/', 'ar', 'رنا فؤاد'],
    'English' => ['/en', 'en', 'Rana Fouad'],
]);

it('keeps the consent line in the cached page, whose form tokens are still stamped per response', function (): void {
    config(['sites.cache.ttl' => 600]);
    privacyNoticeWebsite();

    $this->get(privacyNoticeUrl('/'))->assertOk();
    $cached = $this->get(privacyNoticeUrl('/'))->assertOk()->assertSee('data-form-privacy', false);

    expect((string) $cached->getContent())->toMatch('/name="form_token" value="\d+\.[0-9a-f]+/');
});

it('shows the privacy notice with the owner, their contact and Tawasol\'s processor role, in the website\'s theme', function (string $path, string $locale, string $owner): void {
    privacyNoticeWebsite(['public_email' => 'rana@example.com', 'public_phone' => '+20 100 555 1234']);

    $response = $this->get(privacyNoticeUrl($path))
        ->assertOk()
        ->assertSee('<html lang="'.$locale.'"', false)
        ->assertSee('data-plain-page="privacy"', false)
        ->assertSeeText(__('site.privacy.title', [], $locale))
        ->assertSeeText(__('site.privacy.tawasol', ['owner' => $owner], $locale))
        ->assertSee('href="mailto:rana@example.com"', false)
        ->assertSee('href="tel:+201005551234"', false)
        ->assertSee(e(rtrim((string) config('app.url'), '/').'/legal/privacy?lang='.$locale), false)
        ->assertSee(e(rtrim((string) config('app.url'), '/').'/legal/data-processing?lang='.$locale), false)
        ->assertSee('--site-', false)
        ->assertHeaderMissing('Set-Cookie');

    expect($response->headers->get('Cache-Control'))->toContain('public');
})->with([
    'Arabic' => ['/privacy', 'ar', 'رنا فؤاد'],
    'English' => ['/privacy/en', 'en', 'Rana Fouad'],
]);

it('refuses the privacy notice of a website that is not online, or in a language it does not have', function (): void {
    $this->get(privacyNoticeUrl('/privacy'))->assertNotFound();

    $website = privacyNoticeWebsite();

    $this->get(privacyNoticeUrl('/privacy/fr'))->assertNotFound();

    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn () => app(UnpublishWebsite::class)->handle($website));

    $this->get(privacyNoticeUrl('/privacy'))->assertNotFound()->assertSeeText(__('site.status.not_published.title', [], 'ar'));
});

it('shows a published website\'s own "page not found" in its theme, with a way home', function (): void {
    privacyNoticeWebsite();

    $this->get(privacyNoticeUrl('/no-such-page'))
        ->assertNotFound()
        ->assertSee('data-plain-page="missing"', false)
        ->assertSee('--site-', false)
        ->assertSeeText(__('site.missing.message', [], 'ar'))
        ->assertSee('href="'.route('sites.page', ['site' => 'rana']).'"', false)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeaderMissing('Set-Cookie');
});

it('keeps Tawasol\'s neutral page for an address with no website online', function (): void {
    privacyNoticeWebsite(publish: false);

    $this->get(privacyNoticeUrl('/no-such-page'))
        ->assertNotFound()
        ->assertDontSee('data-plain-page', false)
        ->assertSeeText(__('site.status.not_found.title', [], 'ar'));
});
