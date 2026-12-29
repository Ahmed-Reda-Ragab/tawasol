<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\DTOs\Fields\RepeaterField;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Workspace\Models\Workspace;
use App\Support\Color\Contrast;
use App\Support\Tenancy\CurrentWorkspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

/*
 * The Tech theme (P1-36): its tokens, its layout (top bar, sticky header, column footer)
 * and the sections it restyles; and the Tech preset (P1-37) that starts a website on it.
 */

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
function inTechWorkspace(Closure $callback): mixed
{
    return app(CurrentWorkspace::class)->runAs(test()->workspace->toContext(), $callback);
}

/**
 * Creates a website from the Tech preset through the dashboard, after the given profile.
 *
 * @param  array<string, mixed>|null  $profile  profile attributes, or null for no profile
 */
function techWebsite(?array $profile = [], string $languages = 'ar_en'): Website
{
    if ($profile !== null) {
        inTechWorkspace(fn (): ProfessionalProfile => ProfessionalProfile::factory()->create($profile));
    }

    test()->post(route('websites.store'), ['name' => 'Nile Code', 'languages' => $languages, 'preset' => 'tech'])->assertSessionHasNoErrors();

    return inTechWorkspace(fn (): Website => Website::query()->sole());
}

/**
 * The owner's preview of the website in one language.
 */
function techPreview(Website $website, string $lang = 'en'): string
{
    return (string) test()->get(route('websites.preview', ['website' => $website, 'lang' => $lang]))->assertOk()->getContent();
}

/**
 * The website's home page section of a type.
 */
function techSection(Website $website, string $type): PageSection
{
    return inTechWorkspace(fn (): PageSection => $website->pages()->sole()->sections()->where('type', $type)->sole());
}

/**
 * One section drawn by the Tech theme in English, from its defaults with $content on top.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>  $settings
 */
function techSectionHtml(string $type, string $variant, array $content = [], bool $preview = false, array $settings = []): string
{
    $sectionType = app(SectionRegistry::class)->find($type);
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => $type,
        'variant' => $variant,
        'schema_version' => 1,
        'content' => ['en' => [...(array) $sectionType?->defaults(Locale::English, 'tech'), ...$content]],
        'binding' => $sectionType?->defaultBinding(),
        'settings' => $settings,
        'is_visible' => true,
    ]);

    $site = new SiteContext(Locale::English, app(ProfileReader::class)->current(Locale::English), $preview);

    return (string) app(SectionRenderer::class)->render('tech', $section, $site)?->toHtml();
}

describe('theme', function (): void {
    it('is navy, blue and cyan with a technical font pair, soft corners and three palettes', function (): void {
        $theme = app(ThemeRegistry::class)->find('tech');

        expect($theme?->colors)->toMatchArray(['primary' => '#1f63e6', 'accent' => '#0a8fb0', 'ink' => '#0a1a38', 'bg' => '#ffffff'])
            ->and($theme?->fonts)->toBe(['heading' => 'readex-pro', 'body' => 'ibm-plex-sans-arabic'])
            ->and($theme?->radiusName())->toBe('soft')
            ->and(array_keys($theme->palettes ?? []))->toBe(['midnight', 'slate', 'graphite'])
            ->and($theme?->name(Locale::Arabic))->toBe('تقني')
            ->and($theme?->name(Locale::English))->toBe('Tech');
    });

    it('keeps muted text and the accent readable in its own colours and every palette', function (): void {
        $theme = app(ThemeRegistry::class)->find('tech');

        foreach ([$theme?->colors, ...array_values($theme->palettes ?? [])] as $colors) {
            expect(Contrast::ratio($colors['muted'], $colors['bg']))->toBeGreaterThanOrEqual(Contrast::AA_TEXT)
                ->and(Contrast::ratio($colors['muted'], $colors['surface']))->toBeGreaterThanOrEqual(Contrast::AA_TEXT)
                ->and(Contrast::ratio($colors['accent'], $colors['bg']))->toBeGreaterThanOrEqual(Contrast::AA_GRAPHICS);
        }
    });

    it('renders every section type and layout, wrapped, in both languages', function (Locale $locale): void {
        enterWorkspace($this->workspace);
        ProfessionalProfile::factory()->create(['social_links' => [['platform' => 'github', 'url' => 'https://github.com/sara']]]);
        Service::factory()->create(['name' => ['ar' => 'تطوير تطبيقات', 'en' => 'App development']]);
        $site = new SiteContext($locale, app(ProfileReader::class)->current($locale), preview: true);
        $broken = [];

        foreach (app(SectionRegistry::class)->all() as $type) {
            foreach ($type->variants() as $variant) {
                $section = (new PageSection)->forceFill([
                    'id' => '01JTESTSECTION0000000000000',
                    'type' => $type->key(),
                    'variant' => $variant,
                    'schema_version' => $type->schemaVersion(),
                    'content' => [$locale->value => $type->defaults($locale, 'tech')],
                    'binding' => $type->defaultBinding(),
                    'settings' => [],
                    'is_visible' => true,
                ]);

                $html = (string) app(SectionRenderer::class)->render('tech', $section, $site)?->toHtml();

                if (preg_match('/^\s*<(section|footer) id="'.$type->key().'" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/', $html) !== 1) {
                    $broken[] = "{$type->key()}.{$variant}";
                }
            }
        }

        expect($broken)->toBe([]);
    })->with([
        'Arabic' => [Locale::Arabic],
        'English' => [Locale::English],
    ]);
});

describe('preset', function (): void {
    it('builds a website on the Tech theme with its twelve sections, layouts and settings', function (): void {
        $website = techWebsite();
        $sections = inTechWorkspace(fn () => PageSection::query()->orderBy('sort_order')->get());

        expect($website->template_key)->toBe('tech')
            ->and($website->preset_key)->toBe('tech')
            ->and($sections->pluck('type')->all())->toBe(['hero', 'features', 'about', 'services', 'stats', 'portfolio', 'testimonials', 'logos', 'faq', 'cta', 'contact', 'social'])
            ->and($sections->pluck('variant')->all())->toBe(['split', 'cards', 'image', 'cards', 'band', 'grid', 'cards', 'row', 'accordion', 'band', 'form', 'footer'])
            ->and($sections->pluck('sort_order')->all())->toBe(range(10, 120, 10))
            ->and($sections->firstWhere('type', 'about')->settings)->toEqual(['tone' => 'alt'])
            ->and($sections->firstWhere('type', 'portfolio')->settings)->toEqual(['in_menu' => true])
            ->and($sections->firstWhere('type', 'contact')->settings)->toEqual(['in_menu' => false])
            ->and($sections->firstWhere('type', 'hero')->settings)->toBeNull();
    });

    it('starts every section with content that passes the editor\'s rules in both languages, without images', function (): void {
        $website = techWebsite();
        $form = app(SectionForm::class);

        foreach (inTechWorkspace(fn () => PageSection::query()->orderBy('sort_order')->get()) as $section) {
            $type = app(SectionRegistry::class)->find($section->type);

            expect(array_keys($section->content))->toEqualCanonicalizing(['ar', 'en'])
                ->and(Validator::make(['content' => $section->content], $form->rules($type, $website->languages()))->passes())->toBeTrue("{$section->type} content is invalid");
        }

        expect(techSection($website, 'hero')->content['en']['image'])->toBeNull()
            ->and(array_column(techSection($website, 'portfolio')->content['ar']['items'], 'image'))->toBe([null, null, null]);
    });

    it('writes the demo copy in each language and shares icons, numbers and item ids between them', function (): void {
        $website = techWebsite();
        $hero = techSection($website, 'hero')->content;
        $features = techSection($website, 'features')->content;
        $stats = techSection($website, 'stats')->content;

        expect($hero['ar']['title'])->toBe('حلول برمجية موثوقة تدفع أعمالك إلى الأمام')
            ->and($hero['en']['title'])->toBe('Reliable software that moves your business forward')
            ->and($hero['en']['secondary_url'])->toBe('#portfolio')
            ->and(array_column($features['ar']['items'], 'icon'))->toBe(['code', 'shield', 'bolt'])
            ->and(array_column($features['en']['items'], 'icon'))->toBe(['code', 'shield', 'bolt'])
            ->and($features['en']['items'][0]['title'])->toBe('Clean, tested code')
            ->and($features['ar']['items'][0]['title'])->toBe('شيفرة نظيفة ومختبرة')
            ->and(array_column($stats['en']['items'], 'number'))->toBe(array_column($stats['ar']['items'], 'number'));

        foreach (['features', 'stats', 'portfolio', 'testimonials', 'logos', 'faq'] as $type) {
            $content = techSection($website, $type)->content;
            $ids = array_column($content['ar']['items'], RepeaterField::ID_KEY);

            expect($ids)->not->toBeEmpty()->each->toMatch('/^[0-9a-z]{26}$/')
                ->and(array_column($content['en']['items'], RepeaterField::ID_KEY))->toBe($ids);
        }
    });

    it('is offered on the new-website form beside the Freelancer preset', function (): void {
        $this->get(route('websites.create'))
            ->assertOk()
            ->assertSee('name="preset" value="freelancer"', false)
            ->assertSee('name="preset" value="tech"', false)
            ->assertSee(__('presets.tech.name'))
            ->assertSee(__('websites.create.theme', ['theme' => __('themes.tech.name')]));
    });

    it('previews with upload placeholders for its empty images, in both languages', function (string $lang, string $dir, string $title): void {
        $html = techPreview(techWebsite(), $lang);

        expect($html)->toContain('<html lang="'.$lang.'" dir="'.$dir.'">', $title, __('media.placeholder', [], $lang), 'tech-angle');
    })->with([
        'Arabic' => ['ar', 'rtl', 'حلول برمجية موثوقة تدفع أعمالك إلى الأمام'],
        'English' => ['en', 'ltr', 'Reliable software that moves your business forward'],
    ]);
});

describe('layout', function (): void {
    it('shows the top bar with the public phone and email only when the profile has one', function (): void {
        $html = techPreview(techWebsite(['public_email' => 'sara@example.com', 'public_phone' => '+20 100 123 4567']));

        expect($html)->toContain('data-tech-bar', 'href="tel:+201001234567"', '<bdi dir="ltr">+20 100 123 4567</bdi>', 'href="mailto:sara@example.com"');
    });

    it('leaves the top bar out without a public phone or email', function (?array $profile): void {
        expect(techPreview(techWebsite($profile)))->not->toContain('data-tech-bar');
    })->with([
        'no phone or email' => [['public_email' => null, 'public_phone' => null]],
        'no profile' => [null],
    ]);

    it('offers the header call-to-action only while the page has a contact section', function (): void {
        $website = techWebsite();

        expect(techPreview($website))->toContain('data-tech-cta', 'Get a quote');

        inTechWorkspace(fn (): bool => techSection($website, 'contact')->update(['is_visible' => false]));

        expect(techPreview($website))->not->toContain('data-tech-cta', 'Get a quote');
    });

    it('lists the menu sections in the header, leaving contact to the call-to-action, with an accessible menu button', function (): void {
        $html = techPreview(techWebsite());
        preg_match('#<nav aria-label="Main menu" class="hidden lg:block">(.*?)</nav>#s', $html, $menu);

        expect($menu[1] ?? '')->toContain('href="#about"', 'href="#services"', 'href="#portfolio"', '>Projects<')
            ->not->toContain('href="#contact"')
            ->and($html)->toContain('aria-controls="site-menu"', 'aria-expanded="false"', 'x-on:keydown.escape.window', 'id="site-menu"', 'Open the menu', 'Skip to content', 'Back to top', '<main id="top"');
    });

    it('updates the back-to-top link on every scroll event, so it also hides after a jump to the top', function (): void {
        expect(techPreview(techWebsite()))->toContain('x-on:scroll.window.passive="shown = window.scrollY > 640"')->not->toContain('.throttle');
    });

    it('closes the footer with the social section, after the main content', function (): void {
        $html = techPreview(techWebsite(['social_links' => [['platform' => 'github', 'url' => 'https://github.com/sara']]]));

        expect(strpos($html, '</main>'))->toBeLessThan(strpos($html, '<footer class="tech-night">'))
            ->and(strpos($html, '<footer class="tech-night">'))->toBeLessThan(strpos($html, '<section id="social"'))
            ->and($html)->toContain('Quick links', 'Follow my work', 'href="https://github.com/sara"', '© '.now()->year.' Sara Mansour')
            ->and(substr_count($html, '© '))->toBe(1);
    });

    it('signs the footer itself, with the year isolated, when there is no social section', function (): void {
        $website = techWebsite();
        inTechWorkspace(fn (): bool => techSection($website, 'social')->update(['is_visible' => false]));

        expect(techPreview($website, 'ar'))->toContain('© <bdi>'.now()->year.'</bdi> سارة منصور')->not->toContain('id="social"');
    });
});

describe('sections', function (): void {
    beforeEach(function (): void {
        enterWorkspace($this->workspace);
    });

    it('angles the hero and lets heading-less features ride up over it', function (): void {
        expect(techSectionHtml('hero', 'split'))->toContain('tech-hero', 'tech-panel tech-angle')
            ->and(techSectionHtml('hero', 'centered'))->toContain('tech-hero', 'tech-panel tech-angle')
            ->and(techSectionHtml('features', 'cards', ['title' => '', 'intro' => '']))->toContain('tech-overlap')
            ->and(techSectionHtml('features', 'cards'))->not->toContain('tech-overlap');
    });

    it('draws its signature blocks in navy only in the default tone', function (string $type, string $variant): void {
        ProfessionalProfile::factory()->create(['social_links' => [['platform' => 'github', 'url' => 'https://github.com/sara']]]);

        expect(techSectionHtml($type, $variant))->toContain('tech-night')
            ->and(techSectionHtml($type, $variant, settings: ['tone' => 'brand']))->toContain('data-tone="brand"')->not->toContain('tech-night');
    })->with([
        'hero split' => ['hero', 'split'],
        'hero centered' => ['hero', 'centered'],
        'stats band' => ['stats', 'band'],
        'social footer' => ['social', 'footer'],
    ]);

    it('rings the hero buttons in the accent on the navy and in the primary in other tones', function (string $variant): void {
        $night = techSectionHtml('hero', $variant);
        $alt = techSectionHtml('hero', $variant, settings: ['tone' => 'alt']);

        expect($night)->toContain('focus-visible:outline-accent')->not->toContain('focus-visible:outline-primary')
            ->and($alt)->toContain('focus-visible:outline-primary')->not->toContain('focus-visible:outline-accent');
    })->with(['split', 'centered']);

    it('introduces the owner on the split hero only when the title is the owner\'s own words', function (): void {
        ProfessionalProfile::factory()->create();

        $ownTitle = techSectionHtml('hero', 'split', ['title' => 'Software that lasts', 'subtitle' => 'Web apps and APIs.'], preview: true);
        $profileTitle = techSectionHtml('hero', 'split', preview: true);

        expect($ownTitle)->toContain('Sara Mansour', 'Brand identity designer', 'motion-safe:animate-ping')
            ->and(substr_count($profileTitle, 'Sara Mansour'))->toBe(1)
            ->and(techSectionHtml('hero', 'split', ['title' => 'Software that lasts', 'show_photo' => false], preview: true))->not->toContain('Sara Mansour');
    });

    it('slides portfolio captions in over images without ever hiding the title', function (): void {
        Storage::fake('local');
        Storage::fake('public');
        $uuid = (string) app(UploadWebsiteImage::class)->handle(Website::factory()->create(), UploadedFile::fake()->image('app.jpg', 400, 300))->uuid;

        $html = techSectionHtml('portfolio', 'grid', ['items' => [['image' => $uuid, 'image_alt' => 'The booking app', 'title' => 'Booking app', 'category' => 'Web apps', 'text' => 'Fewer missed visits.']]]);

        expect($html)->toContain('alt="The booking app"', 'class="tech-caption ', 'tech-caption-extra', 'Booking app', 'Fewer missed visits.')
            ->not->toContain('opacity-0')
            ->and(substr_count($html, 'Booking app'))->toBe(1);
    });

    it('prints each stat in a bdi on the band', function (): void {
        expect(techSectionHtml('stats', 'band', ['items' => [['number' => 60, 'prefix' => '', 'suffix' => '+', 'label' => 'Projects']]]))
            ->toContain('<bdi>60+</bdi>', 'Projects');
    });
});
