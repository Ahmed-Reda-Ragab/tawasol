<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\DTOs\RenderedSection;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Support\Str;

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * A stored section of a real type: its defaults in both languages, with $content on top.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>|null  $settings
 */
function menuSection(string $type, array $content = [], ?array $settings = null): PageSection
{
    $sectionType = app(SectionRegistry::class)->find($type);

    return (new PageSection)->forceFill([
        'id' => (string) Str::ulid(),
        'type' => $type,
        'variant' => $sectionType?->variants()[0],
        'schema_version' => 1,
        'content' => collect(Locale::cases())->mapWithKeys(fn (Locale $locale): array => [
            $locale->value => [...(array) $sectionType?->defaults($locale, 'freelancer'), ...$content],
        ])->all(),
        'binding' => $sectionType?->defaultBinding(),
        'settings' => $settings,
        'is_visible' => true,
    ]);
}

/**
 * The sections of a public page in $locale, while the dashboard is in the other language.
 *
 * @param  list<PageSection>  $sections
 * @return list<RenderedSection>
 */
function renderedMenuSections(array $sections, Locale $locale = Locale::English, string $theme = 'minimal'): array
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    return app(SectionRenderer::class)->renderSections($theme, $sections, new SiteContext($locale, app(ProfileReader::class)->current($locale)));
}

/**
 * A whole public page in English with a theme, as sites/page.blade.php draws it.
 *
 * @param  list<PageSection>  $sections
 */
function renderedMenuPage(string $theme, array $sections): string
{
    return view('sites.page', [
        'theme' => app(ThemeRegistry::class)->findOrDefault($theme),
        'site' => new SiteContext(Locale::English, app(ProfileReader::class)->current(Locale::English)),
        'websiteName' => 'Studio Sara',
        'sections' => renderedMenuSections($sections, theme: $theme),
        'previewBar' => null,
    ])->render();
}

it('does not use up an anchor for a section that renders nothing', function (): void {
    ProfessionalProfile::factory()->create(['bio' => null]);

    $sections = renderedMenuSections([
        menuSection('about', ['body' => null]),
        menuSection('about', ['body' => '<p>Hello</p>']),
        menuSection('about', ['body' => '<p>Again</p>']),
    ]);

    expect(array_map(fn (RenderedSection $section): string => $section->anchor, $sections))->toBe(['about', 'about-2'])
        ->and($sections[0]->html->toHtml())->toContain('id="about"', 'Hello');
});

it('puts about, services and contact in the menu unless the owner says otherwise', function (): void {
    ProfessionalProfile::factory()->create();
    Service::factory()->create();

    $inMenu = fn (array $sections): array => collect(renderedMenuSections($sections))
        ->mapWithKeys(fn (RenderedSection $section): array => [$section->anchor => $section->inMenu])
        ->all();

    expect($inMenu([menuSection('hero'), menuSection('about'), menuSection('services'), menuSection('contact'), menuSection('social')]))
        ->toBe(['hero' => false, 'about' => true, 'services' => true, 'contact' => true, 'social' => false])
        ->and($inMenu([
            menuSection('hero', settings: ['in_menu' => true]),
            menuSection('about', settings: ['in_menu' => 'not a yes or no']),
            menuSection('services', settings: ['tone' => 'alt']),
            menuSection('contact', settings: ['in_menu' => false]),
            menuSection('social', settings: ['in_menu' => true]),
        ]))
        ->toBe(['hero' => true, 'about' => true, 'services' => true, 'contact' => false, 'social' => true]);
});

it('labels a menu entry with the section title, else the menu word or the type name in the page language', function (Locale $locale, string $contact, string $hero): void {
    ProfessionalProfile::factory()->create();

    $sections = renderedMenuSections([
        menuSection('contact', ['title' => ' Write to me ']),
        menuSection('contact', ['title' => '']),
        menuSection('hero', ['title' => '']),
    ], $locale);

    expect(array_map(fn (RenderedSection $section): string => $section->menuLabel, $sections))->toBe(['Write to me', $contact, $hero]);
})->with([
    'Arabic' => [Locale::Arabic, 'تواصل', 'الواجهة'],
    'English' => [Locale::English, 'Contact', 'Hero'],
]);

it('builds the site menu from the sections shown in it', function (string $theme): void {
    ProfessionalProfile::factory()->create();

    $html = renderedMenuPage($theme, [
        menuSection('hero', ['title' => 'Welcome'], ['in_menu' => true]),
        menuSection('about', ['title' => 'Who I am']),
        menuSection('contact', settings: ['in_menu' => false]),
        menuSection('contact', ['title' => 'Second office']),
        menuSection('social'),
    ]);

    preg_match('/<nav[^>]*>(.*?)<\/nav>/s', $html, $nav);
    $menu = $nav[1] ?? '';

    expect($menu)->toContain('href="#hero"', 'Welcome', 'href="#about"', 'Who I am', 'href="#contact-2"', 'Second office')
        ->not->toContain('href="#contact"', 'href="#social"')
        ->and(strpos($menu, 'Welcome'))->toBeLessThan(strpos($menu, 'Second office'))
        ->and($html)->toContain('<section id="contact-2"');
})->with(['minimal', 'modern', 'executive']);

it('keys the vCard tabs by anchor, labels them like the menu and opens one from any link to it', function (): void {
    ProfessionalProfile::factory()->create();

    $html = renderedMenuPage('vcard', [
        menuSection('hero', ['title' => 'Sara']),
        menuSection('about', ['title' => 'Who I am']),
        menuSection('contact', ['title' => 'Write to me']),
        menuSection('contact', ['title' => 'Second office']),
        menuSection('hero', ['title' => 'Another hero']),
        menuSection('social'),
    ]);

    expect($html)
        ->toContain('>Who I am</button>', '>Write to me</button>', '>Second office</button>', 'x-on:click="follow($event)"')
        ->toContain("x-show=\"tab === 'about'\"", "x-show=\"tab === 'contact'\"", "x-show=\"tab === 'contact-2'\"", "x-show=\"tab === 'hero-2'\"")
        ->not->toContain("x-show=\"tab === 'hero'\"", "x-show=\"tab === 'social'\"");
});
