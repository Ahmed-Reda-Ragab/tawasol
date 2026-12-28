<?php

declare(strict_types=1);

use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Creates a website from the Freelancer preset through the dashboard, with a profile and one service.
 */
function previewedWebsite(string $languages): Website
{
    $context = test()->workspace->toContext();

    app(CurrentWorkspace::class)->runAs($context, function (): void {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    });

    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return app(CurrentWorkspace::class)->runAs($context, fn (): Website => Website::query()->sole());
}

it('shows the draft in the website language with the live profile and services', function (string $languages, string $lang, string $dir, array $words): void {
    $website = previewedWebsite($languages);

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertSee('<html lang="'.$lang.'" dir="'.$dir.'">', false)
        ->assertSeeInOrder($words);
})->with([
    'Arabic' => ['ar', 'ar', 'rtl', ['سارة منصور', 'من أنا', 'تصميم شعار', 'عندك مشروع؟', 'تابع أعمالي']],
    'English' => ['en', 'en', 'ltr', ['Sara Mansour', 'About me', 'Logo design', 'Have a project in mind?', 'Follow my work']],
]);

it('keeps the draft out of search engines and shared caches', function (): void {
    $response = $this->get(route('websites.preview', previewedWebsite('ar')));

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
});

it('switches between the website languages and ignores any other', function (string $lang, string $expected): void {
    $website = previewedWebsite('ar_en');

    $this->get(route('websites.preview', ['website' => $website, 'lang' => $lang]))
        ->assertOk()
        ->assertSee('<html lang="'.$expected.'"', false)
        ->assertSee(route('websites.preview', ['website' => $website, 'lang' => 'en']), false)
        ->assertSee(route('websites.preview', ['website' => $website, 'lang' => 'ar']), false);
})->with([
    'English' => ['en', 'en'],
    'Arabic' => ['ar', 'ar'],
    'a language the website does not use' => ['fr', 'ar'],
]);

it('offers no language switch for a one-language website', function (): void {
    $website = previewedWebsite('en');

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertDontSee(route('websites.preview', ['website' => $website, 'lang' => 'ar']), false);
});

it('keeps the preview bar in the dashboard language', function (): void {
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();

    $this->get(route('websites.preview', previewedWebsite('ar')))
        ->assertOk()
        ->assertSee('<div lang="en" dir="ltr"', false)
        ->assertSee(__('websites.preview.banner', [], 'en'));
});

it('is only for the signed-in owner', function (): void {
    $website = previewedWebsite('ar');
    auth()->logout();

    $this->get(route('websites.preview', $website))->assertRedirect(route('login'));
});

it('never shows another workspace\'s profile or services, even when a binding names them', function (): void {
    $website = previewedWebsite('en');
    $foreignService = app(CurrentWorkspace::class)->runAs(Workspace::factory()->create()->toContext(), function (): Service {
        ProfessionalProfile::factory()->create(['name' => ['en' => 'Someone Else']]);

        return Service::factory()->create(['name' => ['en' => 'Foreign service']]);
    });

    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), function () use ($website, $foreignService): void {
        $website->pages()->sole()->sections()->where('type', 'services')->sole()
            ->update(['binding' => ['source' => 'catalog.services', 'ids' => [$foreignService->id], 'limit' => 6]]);
    });

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertSee('Sara Mansour')
        ->assertDontSee('Someone Else')
        ->assertDontSee('Foreign service');
});

it('dresses the draft in the website\'s theme', function (string $key, string $primary): void {
    $website = previewedWebsite('ar');
    app(CurrentWorkspace::class)->runAs($this->workspace->toContext(), fn () => $website->update(['template_key' => $key]));

    $this->get(route('websites.preview', $website))
        ->assertOk()
        ->assertSee('--site-primary: '.$primary, false)
        ->assertDontSee(__('websites.preview.back_to_themes'));
})->with([
    'Minimal' => ['minimal', '#0f766e'],
    'Modern' => ['modern', '#8457ea'],
    'Executive' => ['executive', '#1e3a5f'],
    'vCard' => ['vcard', '#2563eb'],
    'Tech' => ['tech', '#1f63e6'],
]);

it('tries another theme on the same content without applying it', function (): void {
    $website = previewedWebsite('ar_en');

    $this->get(route('websites.preview', ['website' => $website, 'theme' => 'modern', 'lang' => 'en']))
        ->assertOk()
        ->assertSee('--site-primary: #8457ea', false)
        ->assertSee('Sara Mansour')
        ->assertSee(__('websites.preview.trying', ['theme' => __('themes.modern.name')]))
        ->assertSee('action="'.route('websites.theme.update', $website).'"', false)
        ->assertSee(route('websites.preview', ['website' => $website, 'theme' => 'modern', 'lang' => 'ar']));

    expect($website->fresh()->template_key)->toBe('minimal');
});

it('shows the current theme when asked for one that does not exist', function (): void {
    $this->get(route('websites.preview', ['website' => previewedWebsite('ar'), 'theme' => 'brutalist']))
        ->assertOk()
        ->assertSee('--site-primary: #0f766e', false)
        ->assertDontSee(__('websites.preview.back_to_themes'));
});

it('drops the owner bar when the gallery embeds the preview', function (): void {
    $website = previewedWebsite('ar');

    $this->get(route('websites.preview', ['website' => $website, 'theme' => 'vcard', 'embed' => 1]))
        ->assertOk()
        ->assertSee('سارة منصور')
        ->assertDontSee(__('websites.preview.banner'))
        ->assertDontSee(__('websites.preview.trying', ['theme' => __('themes.vcard.name')]))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
