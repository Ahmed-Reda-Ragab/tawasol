<?php

declare(strict_types=1);

use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\SectionRevision;
use App\Modules\Sites\Models\Website;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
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
function livePreviewInWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * A website from the Freelancer preset (hero, about, services, contact, social), created through the dashboard.
 */
function livePreviewWebsite(string $languages = 'ar_en'): Website
{
    test()->post(route('websites.store'), ['name' => 'Studio Sara', 'languages' => $languages, 'preset' => 'freelancer']);

    return livePreviewInWorkspace(fn (): Website => Website::query()->sole());
}

function livePreviewSection(Website $website, string $type, int $nth = 0): PageSection
{
    return livePreviewInWorkspace(fn (): PageSection => PageSection::query()
        ->where('website_id', $website->id)
        ->where('type', $type)
        ->orderBy('sort_order')
        ->get()[$nth]);
}

/**
 * Hero content for both languages; $en overrides the English values and $ar the Arabic
 * ones, where shared fields such as the image are posted (the default language).
 *
 * @param  array<string, mixed>  $en
 * @param  array<string, mixed>  $ar
 * @return array<string, array<string, mixed>>
 */
function livePreviewHero(array $en = [], array $ar = []): array
{
    return [
        'ar' => ['title' => 'سارة منصور', 'subtitle' => 'مصممة هويات', 'button_label' => 'تواصل معي', 'show_photo' => '0', ...$ar],
        'en' => ['title' => 'Sara Mansour', 'subtitle' => 'Brand designer', 'button_label' => 'Get in touch', 'show_photo' => '0', ...$en],
    ];
}

it('draws the section from the unsaved form, in the chosen language, and stores nothing', function (): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');
    $stored = $hero->only(['content', 'variant', 'settings', 'updated_at']);

    $response = $this->postJson(route('websites.sections.preview', [$website, $hero]), [
        'content' => livePreviewHero(['title' => 'A title not saved yet']),
        'variant' => 'centered',
        'settings' => ['tone' => 'brand', 'in_menu' => '0'],
        'lang' => 'en',
    ]);

    $response->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('data.section_id', $hero->id)
        ->assertJsonPath('data.locale', 'en');
    expect($response->json('data.html'))
        ->toContain('A title not saved yet', 'data-section-id="'.$hero->id.'"', 'data-tone="brand"', 'id="hero"')
        ->not->toContain('<html', 'سارة منصور')
        ->and($hero->fresh()->only(['content', 'variant', 'settings', 'updated_at']))->toEqual($stored)
        ->and(livePreviewInWorkspace(fn (): int => SectionRevision::query()->count()))->toBe(0);
});

it('draws the website\'s default language when no language or another one is asked for', function (?string $lang): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');

    $this->postJson(route('websites.sections.preview', [$website, $hero]), ['content' => livePreviewHero(), 'lang' => $lang])
        ->assertOk()
        ->assertJsonPath('data.locale', 'ar')
        ->assertJsonPath('data.html', fn (string $html): bool => str_contains($html, 'سارة منصور'));
})->with([
    'none' => [null],
    'not a website language' => ['fr'],
]);

it('draws the layout the owner picked before saving it', function (): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');

    $split = $this->postJson(route('websites.sections.preview', [$website, $hero]), ['content' => livePreviewHero(), 'variant' => 'split', 'lang' => 'en'])->json('data.html');
    $centered = $this->postJson(route('websites.sections.preview', [$website, $hero]), ['content' => livePreviewHero(), 'variant' => 'centered', 'lang' => 'en'])->json('data.html');

    expect($split)->toContain('@3xl:grid-cols-2', __('media.placeholder', [], 'en'))
        ->and($centered)->not->toContain('@3xl:grid-cols-2')
        ->and($hero->fresh()->variant)->toBe('centered');
});

it('draws a chosen library image, from the original while its conversions wait in the queue', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    Queue::fake();
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');
    $uuid = $this->postJson(route('websites.media.store', $website), ['file' => UploadedFile::fake()->image('studio.jpg', 1200, 800)])->json('data.uuid');

    $html = $this->postJson(route('websites.sections.preview', [$website, $hero]), [
        'content' => livePreviewHero(['image_alt' => 'The studio'], ['image' => $uuid]),
        'variant' => 'split',
        'lang' => 'en',
    ])->assertOk()->json('data.html');

    expect($html)->toContain('src="'.route('websites.media.show', ['website' => $website, 'media' => $uuid, 'size' => 'md']).'"', 'width="960" height="640"', 'alt="The studio"')
        ->not->toContain('srcset', __('media.placeholder', [], 'en'));
});

it('gives a later section of a type the same anchor the page gives it', function (): void {
    $website = livePreviewWebsite();
    $about = livePreviewSection($website, 'about');
    $this->postJson(route('websites.sections.copy', [$website, $about]))->assertCreated();
    $copy = livePreviewSection($website, 'about', 1);

    $this->postJson(route('websites.sections.preview', [$website, $copy]), ['lang' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.html', fn (string $html): bool => str_contains($html, 'id="about-2"') && str_contains($html, 'data-section-id="'.$copy->id.'"'));
});

it('answers an empty drawing for a section the page does not show', function (): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');
    $this->putJson(route('websites.sections.update', [$website, $hero]), ['is_visible' => '0'])->assertOk();

    $this->postJson(route('websites.sections.preview', [$website, $hero]), ['content' => livePreviewHero(), 'lang' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.html', '');
});

it('refuses what a save would refuse, naming the field and its language', function (array $input, string $field): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');

    $this->postJson(route('websites.sections.preview', [$website, $hero]), $input)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'too long a title' => [['content' => livePreviewHero(['title' => str_repeat('a', 121)])], 'content.en.title'],
    'an image from outside the library' => [['content' => livePreviewHero([], ['image' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'])], 'content.ar.image'],
    'a layout the type does not have' => [['variant' => 'footer'], 'variant'],
    'an unknown tone' => [['settings' => ['tone' => 'neon']], 'settings.tone'],
]);

it('answers 404 for a section of another website', function (): void {
    $website = livePreviewWebsite();
    $other = livePreviewInWorkspace(fn (): PageSection => PageSection::factory()->create());

    $this->postJson(route('websites.sections.preview', [$website, $other]), [])->assertNotFound();
});

it('sends guests to the sign-in page', function (): void {
    $website = livePreviewWebsite();
    $hero = livePreviewSection($website, 'hero');
    auth()->logout();

    $this->post(route('websites.sections.preview', [$website, $hero]), [])->assertRedirect(route('login'));
});

it('keeps the live preview inside the workspace', function (): void {
    workspaceIsolation(fn (): PageSection => PageSection::factory()->create())
        ->view(fn (PageSection $section): string => route('websites.sections.index', ['website' => $section->website_id, 'section' => $section->id]))
        ->update(fn (PageSection $section): string => route('websites.sections.preview', [$section->website_id, $section]), ['lang' => 'ar'], 'POST')
        ->assert();
});
