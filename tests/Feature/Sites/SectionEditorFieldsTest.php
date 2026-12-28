<?php

declare(strict_types=1);

use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Sites\ShowcaseSection;

/*
 * The editor's field widgets against the server (P1-28, P1-30, P1-31): images from the
 * website's library only, stable item ids, shared fields saved in every language, the
 * section tone, and the form layout the widgets are built on. ShowcaseSection (a test
 * fixture) has every kind of field: translated text, a link, a number, an image, a
 * repeater with an icon, and a gallery.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace();
    $this->workspace->owner->forceFill(['locale' => 'en'])->save();
    $this->actingAs($this->workspace->owner);
    app(SectionRegistry::class)->register(new ShowcaseSection);

    $this->website = Website::factory()->create(['locales' => ['ar', 'en']]);
    $this->photo = editorLibraryImage($this->website);
    $this->section = PageSection::factory()->create([
        'page_id' => WebsitePage::factory()->create(['website_id' => $this->website->id])->id,
        'type' => 'showcase',
        'variant' => 'grid',
        'settings' => ['in_menu' => false, 'kept' => 'yes'],
        'content' => showcaseContent($this->photo),
    ]);
});

/**
 * The uuid of a new image in the website's library.
 */
function editorLibraryImage(Website $website): string
{
    return (string) app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image('photo.jpg', 40, 30))->uuid;
}

/**
 * Stored content in both languages. The gallery item has its caption and alt text in
 * Arabic only, so two English translations are missing.
 *
 * @return array<string, array<string, mixed>>
 */
function showcaseContent(string $photo): array
{
    return [
        'ar' => [
            'title' => 'أعمالي',
            'link' => '#contact',
            'years' => 7,
            'photo' => $photo,
            'faqs' => [['id' => 'faqone', 'question' => 'لماذا؟', 'icon' => 'globe']],
            'gallery' => [['id' => 'galone', 'image' => $photo, 'caption' => 'الأولى', 'alt' => 'صورة أولى']],
        ],
        'en' => [
            'title' => 'My work',
            'link' => '#contact',
            'years' => 7,
            'photo' => $photo,
            'faqs' => [['id' => 'faqone', 'question' => 'Why?', 'icon' => 'globe']],
            'gallery' => [['id' => 'galone', 'image' => $photo, 'caption' => null, 'alt' => null]],
        ],
    ];
}

/**
 * What the editor posts: shared values in the first language only, every item with its id in both.
 *
 * @param  array<string, mixed>  $arabic  overrides of the Arabic values
 * @param  array<string, mixed>  $english  overrides of the English values
 * @return array<string, array<string, mixed>>
 */
function showcasePost(string $photo, array $arabic = [], array $english = []): array
{
    return [
        'ar' => [
            'title' => 'أعمالي',
            'link' => 'https://example.com/work',
            'years' => '9',
            'photo' => $photo,
            'faqs' => [['id' => 'faqone', 'question' => 'لماذا؟', 'icon' => 'globe']],
            'gallery' => [['id' => 'galone', 'image' => $photo, 'caption' => 'الأولى', 'alt' => 'صورة أولى']],
            ...$arabic,
        ],
        'en' => [
            'title' => 'My work',
            'faqs' => [['id' => 'faqone', 'question' => 'Why?']],
            'gallery' => [['id' => 'galone', 'caption' => 'First', 'alt' => 'The first photo']],
            ...$english,
        ],
    ];
}

function showcaseUpdateUrl(): string
{
    return route('websites.sections.update', [test()->website, test()->section]);
}

function showcaseEditorUrl(): string
{
    return route('websites.sections.index', ['website' => test()->website, 'section' => test()->section->id]);
}

it('refuses an image that is not in this website\'s library, in an image field and in a gallery item', function (Closure $arabic, string $key): void {
    $foreign = editorLibraryImage(Website::factory()->create());

    $this->putJson(showcaseUpdateUrl(), ['content' => showcasePost($this->photo, $arabic($foreign))])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$key => __('media.validation.not_in_library')]);

    expect($this->section->fresh()->content)->toEqual(showcaseContent($this->photo));
})->with([
    'another website\'s image' => [fn (string $foreign): array => ['photo' => $foreign], 'content.ar.photo'],
    'another website\'s image in a gallery' => [fn (string $foreign): array => ['gallery' => [['id' => 'galone', 'image' => $foreign]]], 'content.ar.gallery.0.image'],
    'a uuid of no image' => [fn (string $foreign): array => ['photo' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90'], 'content.ar.photo'],
]);

it('saves images from this website\'s library in every language', function (): void {
    $second = editorLibraryImage($this->website);

    $this->putJson(showcaseUpdateUrl(), ['content' => showcasePost($this->photo, [
        'photo' => $second,
        'gallery' => [['id' => 'galone', 'image' => $this->photo], ['id' => 'galtwo', 'image' => $second]],
    ])])->assertOk();

    $content = $this->section->fresh()->content;
    expect($content['en']['photo'])->toBe($second)
        ->and(array_column($content['en']['gallery'], 'image'))->toBe([$this->photo, $second]);
});

it('keeps the ids of repeater and gallery items the editor posts back, in a new order too', function (): void {
    $second = editorLibraryImage($this->website);
    $post = showcasePost($this->photo, [
        'faqs' => [['id' => 'faqtwo', 'question' => 'كيف؟', 'icon' => 'phone'], ['id' => 'faqone', 'question' => 'لماذا؟', 'icon' => 'globe']],
        'gallery' => [['id' => 'galtwo', 'image' => $second, 'caption' => 'الثانية'], ['id' => 'galone', 'image' => $this->photo, 'caption' => 'الأولى']],
    ], [
        'faqs' => [['id' => 'faqone', 'question' => 'Why?'], ['id' => 'faqtwo', 'question' => 'How?']],
        'gallery' => [['id' => 'galone', 'caption' => 'First'], ['id' => 'galtwo', 'caption' => 'Second']],
    ]);

    $this->putJson(showcaseUpdateUrl(), ['content' => $post])->assertOk();
    $this->putJson(showcaseUpdateUrl(), ['content' => $post])->assertOk();

    $content = $this->section->fresh()->content;
    expect($content['en']['faqs'])->toEqual([
        ['id' => 'faqtwo', 'question' => 'How?', 'icon' => 'phone'],
        ['id' => 'faqone', 'question' => 'Why?', 'icon' => 'globe'],
    ])->and($content['en']['gallery'])->toEqual([
        ['id' => 'galtwo', 'image' => $second, 'caption' => 'Second', 'alt' => null],
        ['id' => 'galone', 'image' => $this->photo, 'caption' => 'First', 'alt' => null],
    ])->and(array_column($content['ar']['gallery'], 'id'))->toBe(['galtwo', 'galone']);
});

it('saves a shared field posted only in the first language to every language', function (): void {
    $this->putJson(showcaseUpdateUrl(), ['content' => showcasePost($this->photo)])->assertOk();

    $content = $this->section->fresh()->content;
    expect($content['en'])->toMatchArray(['title' => 'My work', 'link' => 'https://example.com/work', 'years' => 9, 'photo' => $this->photo])
        ->and($content['ar'])->toMatchArray(['title' => 'أعمالي', 'link' => 'https://example.com/work', 'years' => 9, 'photo' => $this->photo])
        ->and($content['en']['faqs'][0])->toEqual(['id' => 'faqone', 'question' => 'Why?', 'icon' => 'globe']);
});

it('stores the section tone and keeps the other settings', function (): void {
    $this->putJson(showcaseUpdateUrl(), ['settings' => ['tone' => 'brand']])->assertOk();

    expect($this->section->fresh()->settings)->toEqual(['in_menu' => false, 'kept' => 'yes', 'tone' => 'brand']);

    $this->putJson(showcaseUpdateUrl(), ['variant' => 'grid', 'settings' => ['in_menu' => '1', 'tone' => 'inverted']])->assertOk();

    expect($this->section->fresh()->settings)->toEqual(['in_menu' => true, 'kept' => 'yes', 'tone' => 'inverted']);
});

it('rejects a tone that does not exist', function (mixed $tone): void {
    $this->putJson(showcaseUpdateUrl(), ['settings' => ['tone' => $tone]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['settings.tone']);

    expect($this->section->fresh()->settings)->toEqual(['in_menu' => false, 'kept' => 'yes']);
})->with([
    'unknown' => ['neon'],
    'a list' => [['brand']],
    'empty' => [''],
]);

it('shows shared fields once, above the language tabs, and translated fields in each tab', function (): void {
    $response = $this->get(showcaseEditorUrl())->assertOk();

    $response->assertSeeInOrder([
        'data-shared-fields',
        'name="content[ar][link]"',
        'name="content[ar][years]"',
        'name="content[ar][photo]"',
        'data-locale-tabs',
        'name="content[ar][title]"',
        'name="content[en][title]"',
        'data-gallery',
    ], false);

    foreach (['link', 'years', 'photo'] as $shared) {
        $response->assertDontSee('name="content[en]['.$shared.']"', false);
    }

    expect($response->getContent())
        ->toMatch('/name="content\[en\]\[title\]"[^>]*dir="ltr"[^>]*lang="en"/')
        ->toMatch('/name="content\[ar\]\[title\]"[^>]*dir="rtl"[^>]*lang="ar"/')
        ->toMatch('/name="content\[ar\]\[years\]"[^>]*dir="ltr"/');
});

it('gives the image widget a hidden input with the chosen uuid and the library to pick from', function (): void {
    $this->get(showcaseEditorUrl())
        ->assertOk()
        ->assertSee('<input type="hidden" name="content[ar][photo]" value="'.$this->photo.'"', false)
        ->assertSee('x-data="imagePicker(', false)
        ->assertSee('data-image-library', false)
        ->assertSee(__('editor.image.library', [], 'en'));
});

it('draws the gallery and repeater items with their ids, posted in every language', function (): void {
    $this->get(showcaseEditorUrl())
        ->assertOk()
        ->assertSee('x-data="repeaterField(', false)
        ->assertSee('galone')
        ->assertSee('faqone')
        ->assertSee("x-bind:name=\"name('ar', index, 'id')\"", false)
        ->assertSee("x-bind:name=\"name('en', index, 'id')\"", false)
        ->assertSee(__('editor.gallery.upload', [], 'en'))
        ->assertSee(__('editor.items.add', [], 'en'));
});

it('offers the layouts as wireframe cards and the tones as swatches in the theme\'s colours', function (): void {
    $this->section->forceFill(['settings' => ['tone' => 'inverted']])->save();
    $colors = app(ThemeRegistry::class)->findOrDefault($this->website->template_key)->colors;

    $response = $this->get(showcaseEditorUrl())
        ->assertOk()
        ->assertSee(__('editor.content.look', [], 'en'))
        ->assertSee(__('editor.tones.brand', [], 'en'))
        ->assertSee('background-color: '.$colors['primary'].'; color: '.$colors['on-primary'].';', false)
        ->assertSee('background-color: '.$colors['ink'].'; color: '.$colors['bg'].';', false);

    expect($response->getContent())
        ->toMatch('/name="variant" value="grid" class="sr-only" checked/')
        ->toMatch('/name="settings\[tone\]" value="inverted" class="sr-only" checked/')
        ->not->toMatch('/name="settings\[tone\]" value="default" class="sr-only" checked/')
        ->not->toContain('<select name="variant"');
});

it('counts the missing translations on each language tab', function (): void {
    $html = (string) $this->get(showcaseEditorUrl())
        ->assertOk()
        ->assertSee(__('ui.missing_count', ['count' => 2], 'en'))
        ->getContent();

    preg_match_all('/<button[^>]*role="tab"[^>]*data-tab="(ar|en)".*?<\/button>/s', $html, $tabs);
    $tabs = array_combine($tabs[1], $tabs[0]);

    expect($tabs['en'])->toMatch('/data-tab-badge="missing"\s+class/')
        ->toContain('data-tab-badge-count aria-hidden="true">2<')
        ->and($tabs['ar'])->toMatch('/data-tab-badge="missing"\s+hidden/')
        ->and($html)->toContain('data-translation="title"');
});
