<?php

declare(strict_types=1);

use App\Enums\Locale;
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
use Illuminate\Support\Facades\Validator;

/*
 * The gallery, portfolio, testimonials and logos sections (P1-34, P1-35). Every
 * behaviour holds in every theme; "shared views" is a theme key with no views of
 * its own, so the shared views in resources/views/sites/sections are used.
 */

beforeEach(function (): void {
    Storage::fake('local');
    Storage::fake('public');

    $this->workspace = enterWorkspace();
    $this->website = Website::factory()->create();
});

/**
 * Renders one section with a theme, starting from its defaults, while the dashboard
 * is in the other language, so any word in the wrong language shows up.
 *
 * @param  array<string, mixed>  $content
 */
function renderShowcase(string $theme, string $type, string $variant, Locale $locale, array $content = [], bool $preview = false): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => $type,
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) app(SectionRegistry::class)->find($type)?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => null,
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview))?->toHtml();
}

/**
 * The uuid of a new image in the test website's library.
 */
function showcaseLibraryImage(): string
{
    return (string) app(UploadWebsiteImage::class)->handle(test()->website, UploadedFile::fake()->image('photo.jpg', 400, 300))->uuid;
}

/**
 * The public URL of one of the image's webp conversions.
 */
function showcaseImageUrl(string $uuid, string $conversion): string
{
    return Storage::disk('public')->url('workspaces/'.test()->workspace->id."/{$uuid}/conversions/file-{$conversion}.webp");
}

dataset('site themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

dataset('gallery variants', ['grid', 'masonry', 'carousel']);

it('renders every variant from its demo content in the page language', function (string $type, string $variant, Locale $locale, array $words, string $theme): void {
    $html = renderShowcase($theme, $type, $variant, $locale, preview: true);

    expect($html)->toMatch('/^\s*<section id="'.$type.'" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/')
        ->toContain(...$words[$type]);
})->with([
    'gallery grid' => ['gallery', 'grid'],
    'gallery masonry' => ['gallery', 'masonry'],
    'gallery carousel' => ['gallery', 'carousel'],
    'portfolio grid' => ['portfolio', 'grid'],
    'portfolio list' => ['portfolio', 'list'],
    'testimonials cards' => ['testimonials', 'cards'],
    'testimonials carousel' => ['testimonials', 'carousel'],
    'logos row' => ['logos', 'row'],
    'logos grid' => ['logos', 'grid'],
])->with([
    'Arabic' => [Locale::Arabic, [
        'gallery' => ['معرض الصور', 'نظرة أقرب على أحدث الأعمال'],
        'portfolio' => ['أعمال مختارة', 'إعادة تصميم متجر إلكتروني', 'تصميم المواقع'],
        'testimonials' => ['ماذا يقول العملاء', 'نور حسن', 'مؤسِّسة مقهى بلوم'],
        'logos' => ['عملاء تعاملت معهم'],
    ]],
    'English' => [Locale::English, [
        'gallery' => ['Gallery', 'A closer look at recent work'],
        'portfolio' => ['Selected work', 'Online store redesign', 'Web design'],
        'testimonials' => ['What clients say', 'Nour Hassan', 'Founder, Bloom Café'],
        'logos' => ['Clients I have worked with'],
    ]],
])->with('site themes');

it('starts each section with demo copy that passes its own rules', function (string $type, Locale $locale): void {
    $sectionType = app(SectionRegistry::class)->find($type);
    $defaults = $sectionType?->defaults($locale, 'freelancer') ?? [];

    expect(Validator::make($defaults, $sectionType?->rules() ?? [])->passes())->toBeTrue()
        ->and($defaults['title'])->not->toBe('');
})->with(['gallery', 'portfolio', 'testimonials', 'logos'])->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

describe('gallery', function (): void {
    it('links each photo to its full-size image and opens it in a labelled lightbox', function (string $variant, string $theme): void {
        $uuid = showcaseLibraryImage();

        $html = renderShowcase($theme, 'gallery', $variant, Locale::English, ['items' => [['image' => $uuid, 'caption' => 'Opening day', 'alt' => 'A full café']]]);

        expect($html)->toContain(
            '<a href="'.showcaseImageUrl($uuid, 'lg').'" data-lightbox-item data-caption="Opening day" x-on:click.prevent="openImage($el)"',
            'alt="A full café"',
            '<figcaption dir="auto" class="text-sm text-muted">Opening day</figcaption>',
            'x-data="siteLightbox" data-lightbox',
            'role="dialog"',
            'aria-modal="true"',
            'aria-label="Image viewer"',
            '<span class="sr-only">Close</span>',
            '<span class="sr-only">Previous image</span>',
            '<span class="sr-only">Next image</span>',
        );
    })->with('gallery variants')->with('site themes');

    it('names a photo link by its position when the image has no description', function (): void {
        $html = renderShowcase('minimal', 'gallery', 'grid', Locale::Arabic, ['items' => [['image' => showcaseLibraryImage(), 'caption' => '', 'alt' => '']]]);

        expect($html)->toContain('aria-label="فتح الصورة 1"', 'aria-label="عارض الصور"', '<span class="sr-only">الصورة التالية</span>');
    });

    it('leaves photos whose image is gone out of public pages and shows them as placeholders in the preview', function (string $variant): void {
        $content = ['items' => [
            ['image' => showcaseLibraryImage(), 'caption' => 'Kept', 'alt' => ''],
            ['image' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90', 'caption' => 'Deleted photo', 'alt' => ''],
        ]];

        $public = renderShowcase('minimal', 'gallery', $variant, Locale::English, $content);
        $preview = renderShowcase('minimal', 'gallery', $variant, Locale::English, $content, preview: true);

        expect(substr_count($public, '<li'))->toBe(1)
            ->and($public)->toContain('Kept')->not->toContain('Deleted photo', __('media.placeholder', [], 'en'))
            ->and(substr_count($preview, '<li'))->toBe(2)
            ->and($preview)->toContain('Kept', 'Deleted photo', __('media.placeholder', [], 'en'));
    })->with('gallery variants');

    it('is left out of public pages without photos and shows placeholders without a lightbox in the preview', function (string $variant): void {
        $preview = renderShowcase('minimal', 'gallery', $variant, Locale::English, preview: true);

        expect(renderShowcase('minimal', 'gallery', $variant, Locale::English))->toBe('')
            ->and(substr_count($preview, __('media.placeholder', [], 'en')))->toBe(3)
            ->and($preview)->not->toContain('<dialog', 'data-lightbox-item');
    })->with('gallery variants');

    it('escapes captions and descriptions, in the text and in the lightbox data', function (): void {
        $html = renderShowcase('minimal', 'gallery', 'grid', Locale::English, ['items' => [
            ['image' => showcaseLibraryImage(), 'caption' => '"><script>alert(1)</script>', 'alt' => '"><img src=x onerror=alert(2)>'],
        ]]);

        expect($html)->toContain('data-caption="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', 'alt="&quot;&gt;&lt;img src=x onerror=alert(2)&gt;"')
            ->not->toContain('<script>', '<img src=x');
    });

    it('wraps the carousel in a labelled region with labelled buttons mirrored in RTL', function (Locale $locale, array $words): void {
        $html = renderShowcase('minimal', 'gallery', 'carousel', $locale, ['items' => [['image' => showcaseLibraryImage(), 'caption' => '', 'alt' => '']]]);

        expect($html)->toContain('x-data="siteCarousel"', 'role="region"', 'tabindex="0"', 'rtl:-scale-x-100', ...$words);
    })->with([
        'Arabic' => [Locale::Arabic, ['aria-roledescription="شريط متتابع"', 'aria-label="معرض الصور"', '<span class="sr-only">عرض السابق</span>', '<span class="sr-only">عرض التالي</span>']],
        'English' => [Locale::English, ['aria-roledescription="carousel"', 'aria-label="Gallery"', '<span class="sr-only">Show previous</span>', '<span class="sr-only">Show next</span>']],
    ]);
});

describe('portfolio', function (): void {
    it('refuses links that are not web, email, phone or same-page links', function (string $url): void {
        $rules = app(SectionRegistry::class)->find('portfolio')?->rules() ?? [];

        expect(Validator::make(['items' => [['title' => 'Store', 'url' => $url]]], $rules)->errors()->keys())->toBe(['items.0.url']);
    })->with(['javascript:alert(1)', ' JavaScript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'vbscript:msgbox(1)']);

    it('prints a stored link only when it is still allowed, opening other websites in a new tab', function (string $theme): void {
        $html = renderShowcase($theme, 'portfolio', 'grid', Locale::English, ['items' => [
            ['title' => 'Store', 'url' => 'https://example.com/store'],
            ['title' => 'Report', 'url' => '#contact'],
            ['title' => 'Forged', 'url' => 'javascript:alert(1)'],
        ]]);

        expect($html)->toContain('href="https://example.com/store"', 'target="_blank" rel="noopener"', 'href="#contact"', 'Forged')
            ->not->toContain('javascript:')
            ->and(substr_count($html, 'target="_blank"'))->toBe(1);
    })->with('site themes');

    it('offers category chips only when the projects use two categories or more', function (string $theme): void {
        $twoCategories = renderShowcase($theme, 'portfolio', 'grid', Locale::English);
        $oneCategory = renderShowcase($theme, 'portfolio', 'grid', Locale::English, ['items' => [
            ['title' => 'Logo', 'category' => 'Branding'],
            ['title' => 'Cups', 'category' => 'Branding'],
        ]]);

        expect($twoCategories)->toContain('x-data="siteCategoryFilter"', 'aria-label="Filter projects by category"', '>All</button>', 'data-category="Web design"', 'x-show="shows($el.dataset.category)"')
            ->and($oneCategory)->toContain('Logo', 'Cups')->not->toContain('siteCategoryFilter', '>All</button>');
    })->with('site themes');

    it('shows a project without an image by its text on public pages and leaves out empty ones', function (string $variant): void {
        $html = renderShowcase('minimal', 'portfolio', $variant, Locale::English, ['items' => [
            ['image' => '0b8a2f3c-6a3e-4d5f-9c1b-2e7d4a6f8b90', 'title' => 'Store redesign', 'text' => 'A shorter checkout.'],
            ['image' => null, 'title' => '', 'category' => 'Print', 'text' => ''],
        ]]);

        expect($html)->toContain('Store redesign', 'A shorter checkout.')->not->toContain('Print', __('media.placeholder'), '<img');
    })->with(['grid', 'list']);

    it('prints a category beside the card text in the accent shade made for small text', function (string $variant): void {
        preg_match('#<p dir="auto" class="([^"]*)">Branding</p>#', renderShowcase('without-views', 'portfolio', $variant, Locale::English, ['items' => [
            ['title' => 'Café identity', 'category' => 'Branding', 'text' => 'A logo and a menu.'],
            ['title' => 'Store redesign', 'category' => 'Web', 'text' => 'A faster store.'],
        ]]), $category);

        expect($category[1] ?? '')->toContain('text-accent-ink');
    })->with(['grid', 'list']);

    it('lays a caption over the project image that stays visible', function (): void {
        $html = renderShowcase('minimal', 'portfolio', 'grid', Locale::English, ['items' => [
            ['image' => showcaseLibraryImage(), 'image_alt' => 'The new store', 'title' => 'Store redesign', 'category' => 'Web'],
        ]]);

        expect($html)->toContain('alt="The new store"', 'absolute inset-x-0 top-0', 'group-hover:from-ink/90', 'group-focus-within:from-ink/90', '<h3 dir="auto"')
            ->not->toContain('opacity-0');
    });

    it('is left out of public pages without projects and asks for them in the preview', function (string $variant): void {
        expect(renderShowcase('minimal', 'portfolio', $variant, Locale::English, ['items' => []]))->toBe('')
            ->and(renderShowcase('minimal', 'portfolio', $variant, Locale::Arabic, ['items' => []], preview: true))->toContain('أضف مشروعاتك من المحرر');
    })->with(['grid', 'list']);
});

describe('testimonials', function (): void {
    it('marks up each quote as a figure with a blockquote and a caption, and mirrors the quote mark', function (string $variant, string $theme): void {
        $html = renderShowcase($theme, 'testimonials', $variant, Locale::English, ['items' => [
            ['quote' => 'Clear and on time.', 'name' => 'Nour Hassan', 'role' => 'Founder'],
            ['quote' => '', 'name' => 'Silent client', 'role' => ''],
        ]]);

        expect($html)->toContain('<blockquote dir="auto"', 'Clear and on time.</blockquote>', '<figcaption', 'Nour Hassan', 'Founder', 'text-accent rtl:-scale-x-100', '>N</span>')
            ->not->toContain('Silent client')
            ->and(substr_count($html, '<figure'))->toBe(1);
    })->with(['cards', 'carousel'])->with('site themes');

    it('shows the client photo when it is in the library', function (): void {
        $uuid = showcaseLibraryImage();

        $html = renderShowcase('minimal', 'testimonials', 'cards', Locale::English, ['items' => [
            ['quote' => 'Great work.', 'name' => 'Nour Hassan', 'photo' => $uuid, 'photo_alt' => 'Nour smiling'],
        ]]);

        expect($html)->toContain('src="'.showcaseImageUrl($uuid, 'md').'"', 'alt="Nour smiling"')->not->toContain('>N</span>');
    });

    it('is left out of public pages without quotes and asks for them in the preview', function (string $variant): void {
        expect(renderShowcase('minimal', 'testimonials', $variant, Locale::English, ['items' => []]))->toBe('')
            ->and(renderShowcase('minimal', 'testimonials', $variant, Locale::English, ['items' => []], preview: true))->toContain('Add what your clients say');
    })->with(['cards', 'carousel']);
});

describe('logos', function (): void {
    it('refuses links that are not web, email, phone or same-page links', function (): void {
        $rules = app(SectionRegistry::class)->find('logos')?->rules() ?? [];

        expect(Validator::make(['items' => [['name' => 'Bloom', 'url' => 'javascript:alert(1)']]], $rules)->errors()->keys())->toBe(['items.0.url'])
            ->and(Validator::make(['items' => [['name' => 'Bloom', 'url' => 'https://bloom.example']]], $rules)->passes())->toBeTrue();
    });

    it('opens other websites in a new tab without passing on ranking, and keeps logos grey until hovered or focused', function (string $variant, string $theme): void {
        $logo = showcaseLibraryImage();

        $html = renderShowcase($theme, 'logos', $variant, Locale::English, ['items' => [
            ['image' => $logo, 'name' => 'Bloom Café', 'url' => 'https://bloom.example'],
            ['image' => $logo, 'name' => 'Harbor Labs', 'url' => '#contact'],
            ['image' => $logo, 'name' => 'Cedar Studio', 'url' => null],
        ]]);

        expect($html)->toContain(
            'href="https://bloom.example"',
            'target="_blank" rel="noopener nofollow"',
            '<span class="sr-only">(opens in a new tab)</span>',
            'href="#contact"',
            'alt="Bloom Café"',
            'alt="Cedar Studio"',
            'grayscale',
            'group-focus-visible:grayscale-0',
        )->and(substr_count($html, 'target="_blank"'))->toBe(1);
    })->with(['row', 'grid'])->with('site themes');

    it('leaves logos whose image is missing out of public pages and shows them as placeholders in the preview', function (string $variant): void {
        $content = ['items' => [
            ['image' => showcaseLibraryImage(), 'name' => 'Bloom Café', 'url' => 'javascript:alert(1)'],
            ['image' => null, 'name' => 'Harbor Labs'],
        ]];

        $public = renderShowcase('minimal', 'logos', $variant, Locale::English, $content);

        expect($public)->toContain('alt="Bloom Café"')->not->toContain('Harbor Labs', 'javascript:', '<a ')
            ->and(renderShowcase('minimal', 'logos', $variant, Locale::English, $content, preview: true))->toContain(__('media.placeholder', [], 'en'));
    })->with(['row', 'grid']);

    it('is left out of public pages without logos and asks for them in the preview', function (string $variant): void {
        expect(renderShowcase('minimal', 'logos', $variant, Locale::English))->toBe('')
            ->and(renderShowcase('minimal', 'logos', $variant, Locale::English, ['items' => []], preview: true))->toContain('Add the logos of your clients');
    })->with(['row', 'grid']);
});
