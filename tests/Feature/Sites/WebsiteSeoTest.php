<?php

declare(strict_types=1);

use App\Modules\Media\Models\Media;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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
        ->assertSee('maxlength="60"', false)
        ->assertSee('maxlength="160"', false)
        ->assertSeeText(__('seo.preview.title'))
        ->assertSeeText($website->slug.'.'.config('sites.domain'))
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
    'a title over 60 characters' => [fn (): array => ['index' => '1', 'title' => ['ar' => str_repeat('س', 61)]], 'title.ar'],
    'a description over 160 characters' => [fn (): array => ['index' => '1', 'description' => ['en' => str_repeat('a', 161)]], 'description.en'],
    'another website\'s image' => [fn (): array => ['index' => '1', 'image' => ['ar' => seoLibraryImage(inSeoWorkspace(fn (): Website => Website::factory()->create()))->uuid]], 'image.ar'],
    'a language the website does not have' => [fn (): array => ['index' => '1', 'title' => ['fr' => 'Studio']], 'title'],
    'an indexing choice that is not yes or no' => [fn (): array => ['index' => 'maybe'], 'index'],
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
