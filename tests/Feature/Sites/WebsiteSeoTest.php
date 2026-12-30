<?php

declare(strict_types=1);

use App\Modules\Media\Models\Media;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SiteAddress;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;

beforeEach(function (): void {
    $this->workspace = Workspace::factory()->create(['default_locale' => 'ar']);
    $this->actingAs($this->workspace->owner);
});

/**
 * Runs the callback inside the test's workspace.
 *
 * @template T
 *
 * @param  Closure(): T  $callback
 * @return T
 */
function inSeoWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * Creates a website through the dashboard, after a profile with the given attributes (none when null).
 *
 * @param  array<string, mixed>|null  $profile
 */
function seoWebsite(string $languages = 'ar_en', ?array $profile = []): Website
{
    if ($profile !== null) {
        inSeoWorkspace(fn (): ProfessionalProfile => ProfessionalProfile::factory()->create($profile));
    }

    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return inSeoWorkspace(fn (): Website => Website::query()->sole());
}

/**
 * A website made before SEO settings existed: no settings, a hero on its home page, and a profile.
 *
 * @param  array<string, mixed>|null  $seo
 */
function olderSeoWebsite(?array $seo = null): Website
{
    return inSeoWorkspace(function () use ($seo): Website {
        ProfessionalProfile::factory()->create();
        $website = Website::factory()->create(['slug' => 'sara', 'locales' => ['ar', 'en'], 'seo' => $seo]);
        PageSection::factory()->for(WebsitePage::factory()->for($website)->create(), 'page')->create();

        return $website;
    });
}

/**
 * Adds an image to the website's library.
 */
function seoLibraryImage(Website $website): Media
{
    Storage::fake('local');
    Storage::fake('public');

    /** @var Media */
    return inSeoWorkspace(fn (): Media => app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('cover.jpg', 1200, 630)));
}

it('fills the SEO settings from the profile when a website is created', function (): void {
    $website = seoWebsite('ar_en');

    expect($website->seo)->toEqual([
        'index' => true,
        'title' => ['ar' => 'سارة منصور — مصممة هويات بصرية', 'en' => 'Sara Mansour — Brand identity designer'],
        'description' => [
            'ar' => 'أساعد الشركات الناشئة على بناء هوية بصرية واضحة ومتسقة.',
            'en' => 'I help startups build a clear, consistent visual identity.',
        ],
        'image' => ['ar' => null, 'en' => null],
    ]);
});

it('fits a long profile into the title and description limits', function (): void {
    $bio = str_repeat('Brand identity and packaging for growing companies. ', 8);
    $website = seoWebsite('en', [
        'name' => ['en' => 'Sara Mansour'],
        'headline' => ['en' => 'Brand identity designer for startups, cafés and small shops'],
        'bio' => ['en' => $bio],
    ]);

    expect($website->seo['title']['en'])->toBe('Sara Mansour — Brand identity designer for startups, cafés…')
        ->and(mb_strlen($website->seo['title']['en']))->toBeLessThanOrEqual(60)
        ->and($website->seo['description']['en'])->toEndWith('…')
        ->and(mb_strlen($website->seo['description']['en']))->toBeLessThanOrEqual(156)
        ->and($bio)->toStartWith(mb_substr($website->seo['description']['en'], 0, -1));
});

it('falls back to the headline, then to the website name', function (?array $profile, string $title, string $description): void {
    $website = seoWebsite('en', $profile);

    expect($website->seo['title']['en'])->toBe($title)
        ->and($website->seo['description']['en'])->toBe($description);
})->with([
    'a profile without a bio' => [['bio' => ['en' => '']], 'Sara Mansour — Brand identity designer', 'Brand identity designer'],
    'no profile' => [null, 'Studio Sara', ''],
]);

it('fills the settings of an older website the first time they are needed', function (Closure $need): void {
    $website = olderSeoWebsite();

    $need($website);

    expect($website->fresh()->seo)->toMatchArray([
        'index' => true,
        'title' => ['ar' => 'سارة منصور — مصممة هويات بصرية', 'en' => 'Sara Mansour — Brand identity designer'],
    ]);
})->with([
    'opening its SEO page' => [fn (Website $website): mixed => test()->get(route('websites.seo.edit', $website))->assertOk()],
    'publishing it' => [fn (Website $website): mixed => test()->post(route('websites.publication.store', $website))->assertSessionHas('status')],
]);

it('keeps what the owner wrote when it fills a new language', function (): void {
    $website = olderSeoWebsite(['index' => false, 'title' => ['ar' => 'عنواني'], 'description' => ['ar' => ''], 'image' => ['ar' => null]]);

    $this->get(route('websites.seo.edit', $website))->assertOk();

    expect($website->fresh()->seo)->toMatchArray([
        'index' => false,
        'title' => ['ar' => 'عنواني', 'en' => 'Sara Mansour — Brand identity designer'],
        'description' => ['ar' => '', 'en' => 'I help startups build a clear, consistent visual identity.'],
    ]);
});

it('shows the settings of each language with a search result preview', function (): void {
    $website = seoWebsite('ar_en');
    $image = seoLibraryImage($website);

    $this->get(route('websites.seo.edit', $website))
        ->assertOk()
        ->assertSee('name="title[ar]"', false)
        ->assertSee('name="description[en]"', false)
        ->assertSee('value="سارة منصور — مصممة هويات بصرية"', false)
        ->assertSee('maxlength="120"', false)
        ->assertSee('maxlength="320"', false)
        ->assertSeeText(__('seo.preview.title'))
        ->assertSeeText(SiteAddress::display($website->slug))
        ->assertSee('name="image[ar]" value="'.$image->uuid.'"', false);
});

it('saves the settings of each language', function (): void {
    $website = seoWebsite('ar_en');
    $image = seoLibraryImage($website);

    $this->put(route('websites.seo.update', $website), [
        'index' => '0',
        'title' => ['ar' => "  استوديو   سارة\n", 'en' => 'Studio Sara'],
        'description' => ['ar' => 'هويات بصرية', 'en' => ''],
        'image' => ['ar' => $image->uuid, 'en' => ''],
    ])->assertRedirect(route('websites.seo.edit', $website))->assertSessionHas('status', __('seo.saved'));

    expect($website->fresh()->seo)->toEqual([
        'index' => false,
        'title' => ['ar' => 'استوديو سارة', 'en' => 'Studio Sara'],
        'description' => ['ar' => 'هويات بصرية', 'en' => ''],
        'image' => ['ar' => $image->uuid, 'en' => null],
    ]);
});

it('refuses settings it cannot use', function (Closure $input, string $field): void {
    $website = seoWebsite('ar_en');
    $before = $website->seo;

    $this->put(route('websites.seo.update', $website), $input($website))->assertSessionHasErrors($field);

    expect($website->fresh()->seo)->toEqual($before);
})->with([
    'a title over 120 characters' => [fn (): array => ['index' => '1', 'title' => ['ar' => str_repeat('س', 121)]], 'title.ar'],
    'a description over 320 characters' => [fn (): array => ['index' => '1', 'description' => ['en' => str_repeat('a', 321)]], 'description.en'],
    'another website\'s image' => [fn (): array => ['index' => '1', 'image' => ['ar' => seoLibraryImage(inSeoWorkspace(fn (): Website => Website::factory()->create()))->uuid]], 'image.ar'],
    'a language the website does not have' => [fn (): array => ['index' => '1', 'title' => ['fr' => 'Studio']], 'title'],
    'an indexing choice that is not yes or no' => [fn (): array => ['index' => 'maybe'], 'index'],
    'another website\'s image as the icon' => [fn (): array => ['index' => '1', 'favicon' => seoLibraryImage(inSeoWorkspace(fn (): Website => Website::factory()->create()))->uuid], 'favicon'],
]);

it('shows a shared link preview and the site icon and Search Console settings', function (): void {
    $website = seoWebsite('ar_en');
    $image = seoLibraryImage($website);

    $this->get(route('websites.seo.edit', $website))
        ->assertOk()
        ->assertSeeText(__('seo.preview.social'))
        ->assertSee('data-social-preview', false)
        ->assertSee('x-on:change="image = '.Js::from($image->getUrl('thumb'))->toHtml().'"', false)
        ->assertSeeText(__('seo.site.title'))
        ->assertSee('name="favicon" value="" class="sr-only" checked', false)
        ->assertSee('name="favicon" value="'.$image->uuid.'"', false)
        ->assertSee('name="google_site_verification"', false);
});

it('warns about a title or description longer than search results show, and saves it', function (): void {
    $website = seoWebsite('ar_en');
    $title = str_repeat('س', 70);
    $description = str_repeat('a', 200);

    $this->get(route('websites.seo.edit', $website))
        ->assertOk()
        ->assertSee('x-show="title.length > 60"', false)
        ->assertSee('x-show="description.length > 160"', false);

    $this->put(route('websites.seo.update', $website), ['index' => '1', 'title' => ['ar' => $title], 'description' => ['en' => $description]])
        ->assertSessionHasNoErrors();

    expect($website->fresh()->seo['title']['ar'])->toBe($title)
        ->and($website->fresh()->seo['description']['en'])->toBe($description);

    $html = $this->get(route('websites.seo.edit', $website))->assertOk()
        ->assertSeeText(__('seo.warnings.title_long', ['max' => 60]))
        ->assertSeeText(__('seo.warnings.description_long', ['max' => 160]))
        ->getContent();

    preg_match('/<p[^>]*data-seo-warning="title"[^>]*>/s', $html, $warning);

    expect($warning[0] ?? '')->not->toContain('x-cloak');
});

it('keeps the settings of a language that is turned off, and brings them back', function (): void {
    $website = seoWebsite('ar_en');
    $this->put(route('websites.seo.update', $website), ['index' => '1', 'title' => ['ar' => 'استوديو سارة', 'en' => 'Studio Sara']]);

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar']);
    $this->put(route('websites.seo.update', $website), ['index' => '1', 'title' => ['ar' => 'سارة']])->assertSessionHasNoErrors();

    expect($website->fresh()->seo['title'])->toEqual(['ar' => 'سارة', 'en' => 'Studio Sara']);

    $this->put(route('websites.languages.update', $website), ['languages' => 'ar_en']);

    $this->get(route('websites.seo.edit', $website))->assertOk()->assertSee('value="Studio Sara"', false);
});

it('makes the image chosen as the site icon into png icons, and can remove it', function (): void {
    $website = seoWebsite('ar');
    $image = seoLibraryImage($website);

    $this->put(route('websites.seo.update', $website), ['index' => '1', 'favicon' => $image->uuid])->assertSessionHasNoErrors();

    $image->refresh();

    expect($website->fresh()->seo['favicon'])->toBe($image->uuid)
        ->and($image->getCustomProperty(Website::FAVICON))->toBeTrue()
        ->and($image->hasGeneratedConversion('favicon-32'))->toBeTrue()
        ->and($image->hasGeneratedConversion('favicon-180'))->toBeTrue();

    Storage::disk('public')->assertExists("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-favicon-32.png");
    Storage::disk('public')->assertExists("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-favicon-180.png");
    expect(getimagesizefromstring(Storage::disk('public')->get("workspaces/{$this->workspace->id}/{$image->uuid}/conversions/file-favicon-180.png")))
        ->toMatchArray([0 => 180, 1 => 180, 'mime' => 'image/png']);

    $this->put(route('websites.seo.update', $website), ['index' => '1', 'favicon' => ''])->assertSessionHasNoErrors();

    expect($website->fresh()->seo)->not->toHaveKey('favicon');
});

it('makes the other library images no icons', function (): void {
    $website = seoWebsite('ar');
    $image = seoLibraryImage($website);

    expect($image->fresh()->getCustomProperty(Website::FAVICON))->toBeNull()
        ->and($image->fresh()->hasGeneratedConversion('favicon-32'))->toBeFalse();
});

it('stores only the code of the Search Console verification tag', function (string $input, string $stored): void {
    $website = seoWebsite('ar');

    $this->put(route('websites.seo.update', $website), ['index' => '1', 'google_site_verification' => $input])->assertSessionHasNoErrors();

    expect($website->fresh()->seo['google_site_verification'])->toBe($stored);
})->with([
    'the code' => ['aB3-dE_9xYz', 'aB3-dE_9xYz'],
    'the code with spaces around it' => ['  aB3-dE_9xYz  ', 'aB3-dE_9xYz'],
    'the whole tag' => ['<meta name="google-site-verification" content="aB3-dE_9xYz" />', 'aB3-dE_9xYz'],
]);

it('rejects a verification code that is not one and saves nothing', function (string $input): void {
    $website = seoWebsite('ar');
    $before = $website->seo;

    $this->put(route('websites.seo.update', $website), ['index' => '1', 'google_site_verification' => $input])->assertSessionHasErrors('google_site_verification');

    expect($website->fresh()->seo)->toEqual($before);
})->with([
    'markup' => ['"><script>alert(1)</script>'],
    'a tag with markup after it' => ['<meta name="google-site-verification" content="aB3"><script>alert(1)</script>'],
    'a tag whose code is markup' => ['<meta name="google-site-verification" content="&quot;&gt;&lt;script&gt;">'],
    'spaces inside' => ['aB3 dE9'],
    'a quote' => ['aB3"'],
    'Arabic letters' => ['رمز'],
    'too long' => [str_repeat('a', 101)],
]);

it('keeps the SEO settings inside the workspace', function (): void {
    $settings = ['index' => true, 'title' => ['ar' => 'Studio'], 'description' => ['ar' => ''], 'image' => ['ar' => null]];

    workspaceIsolation(fn (): Website => Website::factory()->create(['seo' => $settings]))
        ->view(fn (Website $website): string => route('websites.seo.edit', $website))
        ->update(fn (Website $website): string => route('websites.seo.update', $website), ['index' => '0', 'title' => ['ar' => 'Changed']])
        ->assert();
});

it('is only for signed-in owners', function (): void {
    $website = seoWebsite('ar');
    auth()->logout();

    $this->get(route('websites.seo.edit', $website))->assertRedirect(route('login'));
    $this->put(route('websites.seo.update', $website), ['index' => '0'])->assertRedirect(route('login'));
});
