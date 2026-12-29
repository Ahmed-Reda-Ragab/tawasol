<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/*
 * The hero slider (P2-19): two to five slides with an image, a small line, a title, a
 * subtitle and a button, cross-faded or slid; accessible controls, autoplay only when the
 * owner turns it on, and the first image loaded first.
 */

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders a hero slider in one layout, starting from its defaults.
 *
 * @param  array<string, mixed>  $content
 */
function sliderHtml(array $content = [], string $variant = 'fade', Locale $locale = Locale::English, string $theme = 'without-views', bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $type = app(SectionRegistry::class)->find('hero_slider');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'hero_slider',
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
 * One slide with only the given parts filled.
 *
 * @param  array<string, mixed>  $parts
 * @return array<string, mixed>
 */
function sliderSlide(array $parts = []): array
{
    return [...['image' => null, 'image_alt' => '', 'eyebrow' => '', 'title' => 'A slide', 'subtitle' => '', 'button_label' => '', 'button_url' => null], ...$parts];
}

/**
 * The opening tags of the slides, in order.
 *
 * @return list<string>
 */
function sliderSlideTags(string $html): array
{
    preg_match_all('#<div\s+data-slide\s[^>]*>#', $html, $tags);

    return $tags[0];
}

it('shows every slide\'s words in the page language, the first title as the page heading', function (string $variant, Locale $locale, array $titles, string $theme): void {
    $html = sliderHtml(variant: $variant, locale: $locale, theme: $theme);

    expect(sliderSlideTags($html))->toHaveCount(3)
        ->and($html)->toContain(...$titles)
        ->toMatch('#<h1 [^>]*>'.preg_quote($titles[0], '#').'</h1>#u')
        ->and(substr_count($html, '<h1 '))->toBe(1);
})->with(['fade', 'slide'])->with([
    'Arabic' => [Locale::Arabic, ['أفكار تنمّي أعمالك', 'كل ما تحتاجه في مكان واحد', 'عمل تقيس نتائجه']],
    'English' => [Locale::English, ['Ideas that grow your business', 'Everything you need, in one place', 'Work you can measure']],
])->with(['without-views', 'minimal', 'modern', 'executive', 'vcard', 'tech']);

it('names the slideshow, each slide and each control for screen readers', function (string $variant, Locale $locale, array $words): void {
    $html = sliderHtml(variant: $variant, locale: $locale);

    expect($html)->toContain('role="region"', 'aria-roledescription="'.$words[0].'"', 'role="group"', 'aria-roledescription="'.$words[1].'"', 'aria-label="'.$words[2].'"', 'aria-live="polite"', 'aria-controls="hero_slider-slides"', ...array_slice($words, 3))
        ->and(substr_count($html, 'data-slide-dot'))->toBe(3)
        ->and($html)->toMatch('#data-slide-dot[^>]*aria-current="true"#');
})->with(['fade', 'slide'])->with([
    'Arabic' => [Locale::Arabic, ['عرض شرائح', 'شريحة', '1 من 3', 'الشريحة السابقة', 'الشريحة التالية', 'عرض الشريحة 3']],
    'English' => [Locale::English, ['slideshow', 'slide', '1 of 3', 'Previous slide', 'Next slide', 'Show slide 3']],
]);

it('mirrors the arrows and the button arrow in Arabic', function (string $variant): void {
    expect(substr_count(sliderHtml(variant: $variant, locale: Locale::Arabic), 'rtl:-scale-x-100'))->toBe(5);
})->with(['fade', 'slide']);

it('loads the first slide\'s image first and the others lazily, under the owner\'s description', function (string $variant): void {
    Storage::fake('local');
    Storage::fake('public');
    $website = Website::factory()->create();
    $images = array_map(fn (string $name): string => (string) app(UploadWebsiteImage::class)->handle($website, UploadedFile::fake()->image($name, 1600, 900))->uuid, ['one.jpg', 'two.jpg']);

    $html = sliderHtml(['slides' => [
        sliderSlide(['image' => $images[0], 'image_alt' => 'The studio']),
        sliderSlide(['image' => $images[1], 'image_alt' => 'A workshop']),
    ]], $variant);

    preg_match_all('#<img [^>]*>#', $html, $tags);

    expect($tags[0])->toHaveCount(2)
        ->and($tags[0][0])->toContain('loading="eager"', 'fetchpriority="high"', 'alt="The studio"', 'width="', 'height="')
        ->and($tags[0][1])->toContain('loading="lazy"', 'alt="A workshop"')->not->toContain('fetchpriority');
})->with(['fade', 'slide']);

it('cross-fades in place: the slides share one cell and only the first starts visible', function (): void {
    $tags = sliderSlideTags(sliderHtml());

    expect($tags)->each->toContain('col-start-1 row-start-1', 'motion-reduce:transition-none')
        ->and($tags[0])->not->toContain('invisible opacity-0', 'aria-hidden="true"', ' inert')
        ->and($tags[1])->toContain('invisible opacity-0', 'aria-hidden="true"', ' inert')
        ->and(sliderHtml())->toContain('data-mode="fade"');
});

it('slides along a strip that visitors can swipe without JavaScript', function (): void {
    $html = sliderHtml(variant: 'slide');

    expect($html)->toContain('data-mode="slide"', 'snap-x snap-mandatory overflow-x-auto', 'x-on:scroll.passive="scrolled()"')
        ->and(sliderSlideTags($html))->each->toContain('w-full shrink-0 snap-start')->not->toContain('invisible');
});

it('plays by itself only when the owner turns autoplay on, with a pause button', function (string $variant): void {
    expect(sliderHtml(variant: $variant))->toContain('data-autoplay="false"', 'data-interval="6"')->not->toContain('data-slider-toggle')
        ->and(sliderHtml(['autoplay' => true], $variant))->toContain('data-autoplay="true"', 'data-slider-toggle', 'Pause the slideshow');
})->with(['fade', 'slide']);

it('gives every slide\'s button the owner\'s button style', function (string $variant): void {
    expect(sliderHtml(variant: $variant))->toContain('site-button mt-3 inline-flex');
})->with(['fade', 'slide']);

it('shows no controls for a single slide', function (string $variant): void {
    $html = sliderHtml(['slides' => [sliderSlide(), sliderSlide(['title' => ''])]], $variant);

    expect(sliderSlideTags($html))->toHaveCount(1)
        ->and($html)->not->toContain('data-slide-dot', 'Next slide');
})->with(['fade', 'slide']);

it('links a slide\'s button only when it has a label and an allowed address', function (string $variant): void {
    $html = sliderHtml(['slides' => [
        sliderSlide(['title' => 'Linked', 'button_label' => 'Book now', 'button_url' => 'https://example.com/book']),
        sliderSlide(['title' => 'Refused', 'button_label' => 'Steal', 'button_url' => 'javascript:alert(1)']),
        sliderSlide(['title' => 'Unlabelled', 'button_label' => '', 'button_url' => '#contact']),
    ]], $variant);

    expect($html)->toContain('href="https://example.com/book"', 'Book now')
        ->not->toContain('javascript:', 'Steal', 'href="#contact"');
})->with(['fade', 'slide']);

it('is left out without a slide to show, except in the preview', function (string $variant): void {
    $untitled = ['slides' => [sliderSlide(['title' => '']), sliderSlide(['title' => ' '])]];

    expect(sliderHtml($untitled, $variant))->toBe('')
        ->and(sliderHtml($untitled, $variant, preview: true))->toContain('Add items in the editor');
})->with(['fade', 'slide']);

it('escapes the owner\'s words', function (string $variant): void {
    expect(sliderHtml(['slides' => [sliderSlide(['title' => '<img src=x onerror=alert(1)>', 'subtitle' => '<script>x()</script>']), sliderSlide()]], $variant))
        ->toContain('&lt;img src=x onerror=alert(1)&gt;', '&lt;script&gt;')
        ->not->toContain('<img src=x', '<script>x()');
})->with(['fade', 'slide']);

it('asks for two to five slides, each with a title, and safe button links', function (array $slides, array $failing): void {
    $errors = Validator::make(['slides' => $slides], app(SectionRegistry::class)->find('hero_slider')->rules())->errors();

    expect(array_keys($errors->toArray()))->toBe($failing);
})->with([
    'two slides' => [[sliderSlide(), sliderSlide()], []],
    'five slides' => [array_fill(0, 5, sliderSlide()), []],
    'one slide' => [[sliderSlide()], ['slides']],
    'six slides' => [array_fill(0, 6, sliderSlide()), ['slides']],
    'none' => [[], ['slides']],
    'a slide without a title' => [[sliderSlide(), sliderSlide(['title' => ''])], ['slides.1.title']],
    'a javascript link' => [[sliderSlide(), sliderSlide(['button_url' => 'javascript:alert(1)'])], ['slides.1.button_url']],
]);
