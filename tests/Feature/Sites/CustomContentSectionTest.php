<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The custom content section (P2-05): an optional title, formatted text limited to the
 * purify allowlist on save and again on output, and an optional image, as one readable
 * column or two columns.
 */

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
});

/**
 * Renders a custom content section in one layout, starting from its defaults.
 *
 * @param  array<string, mixed>  $content
 */
function customContentHtml(array $content = [], string $variant = 'prose', Locale $locale = Locale::English, string $theme = 'without-views', bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('custom_content');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'custom_content',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $type?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => null,
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview))?->toHtml();
}

/**
 * The body as the editor stores it, cleaned like a save.
 */
function customContentSaved(string $body): string
{
    $content = app(SectionForm::class)->sanitize(app(SectionRegistry::class)->find('custom_content'), ['en' => ['body' => $body]], [Locale::English]);

    return (string) $content['en']['body'];
}

it('shows its title and formatted text in the page language', function (string $variant, Locale $locale, string $title, string $heading, string $theme): void {
    expect(customContentHtml(variant: $variant, locale: $locale, theme: $theme))
        ->toContain($title, '<h3>'.$heading.'</h3>', '<ul><li>')
        ->toContain('dir="auto"');
})->with(['prose', 'two_columns'])->with([
    'Arabic' => [Locale::Arabic, 'منهجي في العمل', 'ما الذي تتوقعه'],
    'English' => [Locale::English, 'My approach', 'What you can expect'],
])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('keeps headings, lists, quotes, emphasis and safe links when saved', function (): void {
    $body = '<h3>Plan</h3><h4>Steps</h4><p><strong>Bold</strong> <em>italic</em> <b>b</b> <i>i</i><br>next</p><ol><li>One</li></ol><ul><li>Two</li></ul><blockquote>Quoted</blockquote><p><a href="#contact">Contact</a> <a href="mailto:sara@example.com">Mail</a></p>';

    expect(customContentSaved($body))->toBe($body);
});

it('opens a link to another website in a new tab, without passing it the page', function (): void {
    expect(customContentSaved('<p><a href="https://example.com/work" target="_self">Work</a></p>'))
        ->toBe('<p><a href="https://example.com/work" rel="nofollow noreferrer noopener" target="_blank">Work</a></p>');
});

it('strips scripts, styles, frames, images, event attributes and unsafe links when saved', function (string $unsafe, string $kept): void {
    expect(customContentSaved($unsafe))->toBe($kept);
})->with([
    'a script' => ['<p>Hi<script>steal()</script></p>', '<p>Hi</p>'],
    'a style element' => ['<style>body{display:none}</style><p>Hi</p>', '<p>Hi</p>'],
    'a style attribute' => ['<p style="position:fixed">Hi</p>', '<p>Hi</p>'],
    'an event attribute' => ['<p onclick="steal()" onmouseover="x()">Hi</p>', '<p>Hi</p>'],
    'an iframe' => ['<iframe src="https://evil.example"></iframe><p>Hi</p>', '<p>Hi</p>'],
    'an image' => ['<p>Hi<img src="x" onerror="steal()"></p>', '<p>Hi</p>'],
    'a javascript link' => ['<p><a href="javascript:steal()">Hi</a></p>', '<p><a>Hi</a></p>'],
    'a class and an id' => ['<p class="fixed" id="contact">Hi</p>', '<p>Hi</p>'],
]);

it('purifies stored text again when it is shown, in both layouts', function (string $variant): void {
    expect(customContentHtml(['body' => '<p onclick="x()">Hello <strong>there</strong><script>steal()</script></p>'], $variant))
        ->toContain('<p>Hello <strong>there</strong></p>')
        ->not->toContain('script', 'onclick');
})->with(['prose', 'two_columns']);

it('is left out with nothing to show, except in the preview', function (string $variant, string $theme): void {
    $empty = ['title' => '', 'body' => '<p> </p>', 'image' => null];

    expect(customContentHtml($empty, $variant, theme: $theme))->toBe('')
        ->and(customContentHtml($empty, $variant, theme: $theme, preview: true))->toContain('Write your text in the editor');
})->with(['prose', 'two_columns'])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('shows its image with the owner\'s description in both layouts', function (string $variant): void {
    Storage::fake('local');
    Storage::fake('public');
    $uuid = (string) app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('desk.jpg', 1200, 900))->uuid;

    expect(customContentHtml(['image' => $uuid, 'image_alt' => 'My desk & tools'], $variant))
        ->toContain('srcset=', 'alt="My desk &amp; tools"', 'loading="lazy"');
})->with(['prose', 'two_columns']);

it('sets the title beside the text in two columns when there is no image', function (): void {
    expect(customContentHtml(variant: 'two_columns'))->toContain('lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]', 'contents')
        ->and(customContentHtml(['title' => ''], 'two_columns'))->toContain('max-w-3xl')->not->toContain('lg:grid-cols-');
});

it('refuses text longer than its limit', function (): void {
    $workspace = $this->workspace;
    $workspace->owner->forceFill(['locale' => 'en'])->save();
    $website = Website::factory()->create(['locales' => ['en']]);
    $section = PageSection::factory()->create([
        'page_id' => WebsitePage::factory()->create(['website_id' => $website->id])->id,
        'type' => 'custom_content',
        'variant' => 'prose',
        'content' => ['en' => ['title' => 'Before']],
    ]);

    $this->actingAs($workspace->owner)
        ->putJson(route('websites.sections.update', [$website, $section]), ['content' => ['en' => ['title' => 'After', 'body' => '<p>'.str_repeat('a', 10001).'</p>']]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['content.en.body']);

    expect($section->fresh()->content)->toEqual(['en' => ['title' => 'Before']]);
});

it('stores the text cleaned when the owner saves it', function (): void {
    $workspace = $this->workspace;
    $workspace->owner->forceFill(['locale' => 'en'])->save();
    $website = Website::factory()->create(['locales' => ['ar', 'en']]);
    $section = PageSection::factory()->create([
        'page_id' => WebsitePage::factory()->create(['website_id' => $website->id])->id,
        'type' => 'custom_content',
        'variant' => 'prose',
        'content' => ['ar' => [], 'en' => []],
    ]);

    $this->actingAs($workspace->owner)
        ->putJson(route('websites.sections.update', [$website, $section]), ['content' => [
            'ar' => ['title' => 'منهجي', 'body' => '<p onclick="x()">نص<script>steal()</script></p>'],
            'en' => ['title' => 'Approach', 'body' => '<h3 style="color:red">Text</h3>'],
        ]])
        ->assertOk();

    expect($section->fresh()->content)->toEqual([
        'ar' => ['title' => 'منهجي', 'body' => '<p>نص</p>'],
        'en' => ['title' => 'Approach', 'body' => '<h3>Text</h3>'],
    ]);
});
