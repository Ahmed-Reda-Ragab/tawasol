<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Themes\Themes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders one section in one layout with a theme, starting from its defaults, while the
 * dashboard is in the other language, so any word in the wrong language shows up.
 *
 * @param  array<string, mixed>  $content
 */
function contentSectionHtml(string $theme, string $type, string $variant, Locale $locale, array $content = [], bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $sectionType = app(SectionRegistry::class)->find($type);
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => $type,
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $sectionType?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => $sectionType?->defaultBinding(),
        'settings' => [],
        'is_visible' => true,
    ]);

    $site = new SiteContext($locale, app(ProfileReader::class)->current($locale), $preview);

    return (string) app(SectionRenderer::class)->render($theme, $section, $site)?->toHtml();
}

/**
 * The uuid of a new image in a new website's library.
 */
function contentSectionImage(): string
{
    Storage::fake('local');
    Storage::fake('public');

    return (string) app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('photo.jpg', 1200, 900))->uuid;
}

/**
 * A word each layout shows from its starting copy (or the live catalog) in the page language.
 */
function contentSectionWord(string $type, Locale $locale): string
{
    $line = static fn (string $key): mixed => __("sections.defaults.{$key}", [], $locale->value);

    return match ($type) {
        'hero' => $line('hero.eyebrow'),
        'about' => $line('about.checklist')[0],
        'services' => $locale === Locale::Arabic ? 'تصميم شعار' : 'Logo design',
        'features' => $line('features.items')[0]['title'],
        'stats' => $line('stats.items')[0]['label'],
        'cta' => $line('cta.title'),
        'faq' => $line('faq.items')[0]['question'],
        'pricing' => $locale === Locale::Arabic ? 'تصميم شعار' : 'Logo design',
        'custom_content' => $line('custom_content.title'),
        'process' => $line('process.items')[0]['title'],
        'team' => $line('team.items')[0]['name'],
        'hero_slider' => $line('hero_slider.slides')[0]['title'],
    };
}

/*
 * "shared views" is a theme key with no views of its own, so every section falls back
 * to the shared views in resources/views/sites/sections.
 */
dataset('content section themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

dataset('content section layouts', [
    'hero split' => ['hero', 'split'],
    'hero cover' => ['hero', 'cover'],
    'about image' => ['about', 'image'],
    'services icons' => ['services', 'icons'],
    'features cards' => ['features', 'cards'],
    'features icons' => ['features', 'icons'],
    'stats band' => ['stats', 'band'],
    'stats cards' => ['stats', 'cards'],
    'cta band' => ['cta', 'band'],
    'cta boxed' => ['cta', 'boxed'],
    'faq accordion' => ['faq', 'accordion'],
    'faq columns' => ['faq', 'columns'],
    'pricing cards' => ['pricing', 'cards'],
    'pricing table' => ['pricing', 'table'],
    'custom content prose' => ['custom_content', 'prose'],
    'custom content two columns' => ['custom_content', 'two_columns'],
    'process steps' => ['process', 'steps'],
    'process cards' => ['process', 'cards'],
    'team grid' => ['team', 'grid'],
    'team list' => ['team', 'list'],
    'hero slider fade' => ['hero_slider', 'fade'],
    'hero slider slide' => ['hero_slider', 'slide'],
]);

dataset('content section languages', [
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

it('renders every new layout in every theme, wrapped and in the page language only', function (string $type, string $variant, Locale $locale, string $theme): void {
    ProfessionalProfile::factory()->create();
    Service::factory()->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
    $other = $locale === Locale::Arabic ? Locale::English : Locale::Arabic;

    expect(contentSectionHtml($theme, $type, $variant, $locale))
        ->toMatch('/^\s*<section id="'.$type.'" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/')
        ->toContain(e(contentSectionWord($type, $locale)))
        ->not->toContain(e(contentSectionWord($type, $other)));
})->with('content section layouts')->with('content section languages')->with('content section themes');

describe('hero', function (): void {
    it('shows the eyebrow and the second button in every theme only when they are filled', function (string $variant, string $theme): void {
        ProfessionalProfile::factory()->create();

        expect(contentSectionHtml($theme, 'hero', $variant, Locale::English))
            ->toContain('Let’s work together', 'href="#services"', 'See my services', 'href="#contact"')
            ->and(contentSectionHtml($theme, 'hero', $variant, Locale::English, ['eyebrow' => '', 'secondary_label' => '']))
            ->not->toContain('Let’s work together', 'See my services', 'href="#services"')
            ->and(contentSectionHtml($theme, 'hero', $variant, Locale::English, ['secondary_url' => null]))
            ->not->toContain('See my services');
    })->with(['centered', 'split', 'cover'])->with('content section themes');

    it('never links the second button to a refused address saved before the rules', function (string $variant, string $theme): void {
        expect(contentSectionHtml($theme, 'hero', $variant, Locale::English, ['secondary_url' => 'javascript:alert(1)']))
            ->not->toContain('javascript:', 'See my services');
    })->with(['centered', 'split', 'cover'])->with('content section themes');

    it('prints the eyebrow in the accent shade made for small text', function (string $variant, string $theme): void {
        preg_match('#<p class="([^"]*)"[^>]*>\s*(<span aria-hidden="true"[^>]*></span>\s*)?(<span dir="auto">)?Let’s work together#u', contentSectionHtml($theme, 'hero', $variant, Locale::English), $eyebrow);

        expect($eyebrow[1] ?? '')->toContain('text-accent-ink');
    })->with([
        'centered' => ['centered', 'without-views'],
        'split' => ['split', 'without-views'],
        'split in Minimal' => ['split', 'minimal'],
        'centered in Modern' => ['centered', 'modern'],
    ]);

    it('runs the Modern gradients from the start side in both directions', function (Locale $locale): void {
        expect(contentSectionHtml('modern', 'about', 'text', $locale, ['title' => 'About', 'body' => '<p>Text</p>']))
            ->toContain('bg-linear-to-r rtl:bg-linear-to-l from-primary to-accent')
            ->not->toMatch('/bg-linear-to-r (?!rtl:bg-linear-to-l)/');
    })->with('content section languages');

    it('loads the image of the split and cover layouts eagerly, with its alt text', function (string $variant): void {
        $uuid = contentSectionImage();

        expect(contentSectionHtml('minimal', 'hero', $variant, Locale::English, ['image' => $uuid, 'image_alt' => 'Sara & her studio']))
            ->toContain('srcset=', 'loading="eager"', 'alt="Sara &amp; her studio"');
    })->with(['split', 'cover']);
});

describe('about', function (): void {
    it('shows the checklist and the button after the text in every theme', function (string $variant, string $theme): void {
        ProfessionalProfile::factory()->create();

        expect(contentSectionHtml($theme, 'about', $variant, Locale::Arabic))
            ->toContain('خطة واضحة وجدول زمني قبل البدء', 'دعم بعد التسليم', 'href="#contact"', 'ابدأ مشروعك معي')
            ->and(contentSectionHtml($theme, 'about', $variant, Locale::Arabic, ['checklist' => [], 'button_label' => '']))
            ->not->toContain('خطة واضحة', 'ابدأ مشروعك معي');
    })->with(['text', 'image'])->with('content section themes');

    it('is left out without a text or bio, even with a checklist, except in the preview', function (): void {
        expect(contentSectionHtml('without-views', 'about', 'image', Locale::English))->toBe('')
            ->and(contentSectionHtml('without-views', 'about', 'image', Locale::English, preview: true))->toContain('Write an introduction');
    });
});

describe('services', function (): void {
    it('lists the services beside an icon, with prices only when the owner shows them', function (string $theme): void {
        Service::factory()->priced(PriceType::StartingAt, 150000)->create(['name' => ['en' => 'Logo design']]);

        expect(contentSectionHtml($theme, 'services', 'icons', Locale::English))->toContain('Logo design', '<svg', 'From')
            ->and(contentSectionHtml($theme, 'services', 'icons', Locale::English, ['show_prices' => false]))->not->toContain('From')
            ->and(contentSectionHtml($theme, 'services', 'icons', Locale::English, ['show_prices' => false]))->toContain('Logo design');
    })->with('content section themes');

    it('prints the small Modern labels, the about title and the service numbers, in the accent shade made for text', function (): void {
        ProfessionalProfile::factory()->create();
        Service::factory()->create(['name' => ['en' => 'Logo design']]);

        expect(contentSectionHtml('modern', 'about', 'text', Locale::English))->toContain('font-heading text-sm font-semibold text-accent-ink')
            ->and(contentSectionHtml('modern', 'services', 'cards', Locale::English))->toContain('font-heading text-sm font-semibold text-accent-ink tabular-nums');
    });
});

describe('images', function (): void {
    it('asks for an image in the preview, in the website language, and prints none on a public page', function (string $type, string $variant): void {
        $placeholder = __('media.placeholder', [], 'ar');

        expect(contentSectionHtml('without-views', $type, $variant, Locale::Arabic, preview: true))->toContain($placeholder)
            ->and(contentSectionHtml('without-views', $type, $variant, Locale::Arabic))->not->toContain($placeholder, '<img', 'srcset');
    })->with([
        'hero split' => ['hero', 'split'],
        'hero cover' => ['hero', 'cover'],
        'cta band' => ['cta', 'band'],
        'cta boxed' => ['cta', 'boxed'],
        'custom content two columns' => ['custom_content', 'two_columns'],
        'hero slider fade' => ['hero_slider', 'fade'],
        'hero slider slide' => ['hero_slider', 'slide'],
    ]);

    it('asks for the about image in the preview, in the website language, and prints none on a public page', function (): void {
        ProfessionalProfile::factory()->create();
        $placeholder = __('media.placeholder', [], 'ar');

        expect(contentSectionHtml('without-views', 'about', 'image', Locale::Arabic, preview: true))->toContain($placeholder)
            ->and(contentSectionHtml('without-views', 'about', 'image', Locale::Arabic))->not->toContain($placeholder, '<img', 'srcset')
            ->toContain('أساعد الشركات الناشئة');
    });
});

describe('features', function (): void {
    it('draws each point\'s icon, and a neutral mark for an icon the set no longer has', function (string $variant): void {
        $html = contentSectionHtml('without-views', 'features', $variant, Locale::English, ['items' => [
            ['icon' => 'star', 'title' => 'Five-star work', 'text' => ''],
            ['icon' => 'retired-icon', 'title' => 'Kept anyway', 'text' => 'Still shown'],
            ['icon' => 'heart', 'title' => '', 'text' => ''],
        ]]);

        expect($html)->toContain('Five-star work', 'Kept anyway', 'Still shown', 'M12 3.2 14.13 9.76', 'M9 12.75 11.25 15 15 9.75')
            ->not->toContain('M12 20.25s-8.25-4.6');
    })->with(['cards', 'icons']);

    it('is left out without points, except in the preview', function (string $variant): void {
        expect(contentSectionHtml('without-views', 'features', $variant, Locale::English, ['items' => []]))->toBe('')
            ->and(contentSectionHtml('without-views', 'features', $variant, Locale::English, ['items' => []], preview: true))
            ->toContain('Add items in the editor');
    })->with(['cards', 'icons']);
});

describe('stats', function (): void {
    it('prints each number in a bdi, formatted with Western digits in both languages', function (string $variant, Locale $locale): void {
        $html = contentSectionHtml('without-views', 'stats', $variant, $locale, ['items' => [
            ['number' => 1500, 'prefix' => '', 'suffix' => '+', 'label' => 'Projects'],
            ['number' => 4.9, 'prefix' => '', 'suffix' => '/5', 'label' => 'Rating'],
            ['number' => 'many', 'prefix' => '', 'suffix' => '', 'label' => 'Not a number'],
        ]]);

        expect($html)->toContain('<bdi>1,500+</bdi>', '<bdi>4.9/5</bdi>', 'Projects', 'Rating')
            ->not->toContain('Not a number');
    })->with(['band', 'cards'])->with('content section languages');

    it('spaces a word before or after the number, but keeps a sign attached', function (string $variant): void {
        expect(contentSectionHtml('without-views', 'stats', $variant, Locale::Arabic, ['items' => [
            ['number' => 10, 'prefix' => '', 'suffix' => 'سنوات', 'label' => 'من الخبرة'],
            ['number' => 2.5, 'prefix' => 'أكثر من', 'suffix' => 'مليون', 'label' => 'مستخدم'],
            ['number' => 40, 'prefix' => '$', 'suffix' => 'K+', 'label' => 'وفّرها العملاء'],
        ]]))->toContain('<bdi>10 سنوات</bdi>', '<bdi>أكثر من 2.5 مليون</bdi>', '<bdi>$40K+</bdi>');
    })->with(['band', 'cards']);

    it('shows its starting numbers', function (string $variant): void {
        expect(contentSectionHtml('without-views', 'stats', $variant, Locale::Arabic))
            ->toContain('<bdi>8+</bdi>', '<bdi>120+</bdi>', '<bdi>98%</bdi>', '<bdi>4.9/5</bdi>', 'سنوات من الخبرة');
    })->with(['band', 'cards']);
});

describe('call to action', function (): void {
    it('links its button only to an allowed address', function (string $variant): void {
        expect(contentSectionHtml('without-views', 'cta', $variant, Locale::English))->toContain('href="#contact"', 'Let’s talk')
            ->and(contentSectionHtml('without-views', 'cta', $variant, Locale::English, ['button_url' => 'javascript:alert(1)']))
            ->not->toContain('javascript:', 'Let’s talk')
            ->and(contentSectionHtml('without-views', 'cta', $variant, Locale::English, ['button_url' => ' https://example.com/book ']))
            ->toContain('href="https://example.com/book"');
    })->with(['band', 'boxed']);

    it('is left out with nothing to say, except in the preview', function (string $variant): void {
        $empty = ['title' => '', 'text' => '', 'button_label' => ''];

        expect(contentSectionHtml('without-views', 'cta', $variant, Locale::English, $empty))->toBe('')
            ->and(contentSectionHtml('without-views', 'cta', $variant, Locale::English, $empty, preview: true))->toContain('data-section-id');
    })->with(['band', 'boxed']);
});

describe('faq', function (): void {
    it('opens each answer with a native details element', function (): void {
        expect(contentSectionHtml('without-views', 'faq', 'accordion', Locale::English))
            ->toContain('<details', '<summary', 'How long does a project take?', 'Most projects take two to six weeks');
    });

    it('prints FAQPage JSON-LD that is valid and cannot close its script element', function (string $variant, string $theme): void {
        $question = 'Is </script><script>alert(1)</script> safe?';
        $answer = "Yes & \"quoted\" 'single' <b>bold</b>\nنعم";

        $html = contentSectionHtml($theme, 'faq', $variant, Locale::English, ['items' => [
            ['question' => $question, 'answer' => $answer],
            ['question' => 'Not answered yet', 'answer' => ''],
        ]]);

        expect(preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches))->toBe(1)
            ->and(substr_count($html, '</script>'))->toBe(1)
            ->and($html)->not->toContain('<script>alert(1)')->toContain(e($question));

        $data = json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR);

        expect($data)->toBe([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [
                ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]],
            ],
        ]);
    })->with(['accordion', 'columns'])->with('content section themes');

    it('is left out without questions and prints no JSON-LD in the preview', function (string $variant): void {
        expect(contentSectionHtml('without-views', 'faq', $variant, Locale::English, ['items' => []]))->toBe('')
            ->and(contentSectionHtml('without-views', 'faq', $variant, Locale::English, ['items' => []], preview: true))
            ->toContain('Add items in the editor')->not->toContain('application/ld+json');
    })->with(['accordion', 'columns']);
});
