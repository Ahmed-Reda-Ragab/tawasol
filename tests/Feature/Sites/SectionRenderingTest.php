<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\Certification;
use App\Modules\Profile\Models\Education;
use App\Modules\Profile\Models\Experience;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Profile\Models\Project;
use App\Modules\Profile\Models\Skill;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Themes\Themes;

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders one section with a theme, starting from its defaults, while the dashboard
 * is in the other language, so any word in the wrong language shows up.
 *
 * @param  array<string, mixed>  $content
 * @param  array<string, mixed>  $settings
 */
function renderSection(string $theme, string $type, Locale $locale, array $content = [], bool $preview = false, ?array $binding = null, array $settings = []): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $sectionType = app(SectionRegistry::class)->find($type);
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => $type,
        'variant' => $sectionType?->variants()[0],
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $sectionType?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => $binding ?? $sectionType?->defaultBinding(),
        'settings' => $settings,
        'is_visible' => true,
    ]);

    $site = new SiteContext($locale, app(ProfileReader::class)->current($locale), $preview);

    return (string) app(SectionRenderer::class)->render($theme, $section, $site)?->toHtml();
}

/*
 * Every behaviour below holds in every theme: themes change the look, never what is shown.
 * "shared views" is a theme key with no views of its own, so every section falls back
 * to the shared views in resources/views/sites/sections.
 */
dataset('themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

$languages = [
    'Arabic' => [Locale::Arabic, 'سارة منصور', 'مصممة هويات بصرية', 'تواصل معي'],
    'English' => [Locale::English, 'Sara Mansour', 'Brand identity designer', 'Get in touch'],
];

describe('hero', function () use ($languages): void {
    it('falls back to the profile name and headline in the page language', function (Locale $locale, string $name, string $headline, string $button, string $theme): void {
        ProfessionalProfile::factory()->create();

        $html = renderSection($theme, 'hero', $locale);

        expect($html)->toContain($name, $headline, $button, 'href="#contact"');
    })->with($languages)->with('themes');

    it('shows the owner\'s own title and escapes it', function (string $theme): void {
        ProfessionalProfile::factory()->create();

        $html = renderSection($theme, 'hero', Locale::English, ['title' => '<img src=x onerror=alert(1)>']);

        expect($html)->toContain('&lt;img src=x onerror=alert(1)&gt;')->not->toContain('<img src=x')->not->toContain('Sara Mansour</h1>');
    })->with('themes');
});

describe('about', function (): void {
    it('shows the profile bio when the section has no text of its own', function (Locale $locale, string $bio, string $theme): void {
        ProfessionalProfile::factory()->create();

        expect(renderSection($theme, 'about', $locale))->toContain($bio);
    })->with([
        'Arabic' => [Locale::Arabic, 'أساعد الشركات الناشئة'],
        'English' => [Locale::English, 'I help startups'],
    ])->with('themes');

    it('purifies stored rich text again when it is shown', function (string $theme): void {
        $html = renderSection($theme, 'about', Locale::English, ['body' => '<p>Hello <strong>there</strong><script>steal()</script></p>']);

        expect($html)->toContain('<p>Hello <strong>there</strong></p>')->not->toContain('script');
    })->with('themes');

    it('is left out when there is nothing to say, except in the preview', function (string $theme): void {
        expect(renderSection($theme, 'about', Locale::English))->toBe('')
            ->and(renderSection($theme, 'about', Locale::Arabic, preview: true))->toContain('اكتب نبذة هنا');
    })->with('themes');
});

describe('services', function (): void {
    it('lists active catalog services with prices in the page language', function (Locale $locale, string $name, string $price, string $theme): void {
        Service::factory()->priced(PriceType::StartingAt, 150000)->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
        Service::factory()->inactive()->create(['name' => ['ar' => 'متوقفة', 'en' => 'Paused']]);

        expect(renderSection($theme, 'services', $locale))->toContain($name, $price)->not->toContain('Paused', 'متوقفة');
    })->with([
        'Arabic' => [Locale::Arabic, 'تصميم شعار', 'يبدأ من'],
        'English' => [Locale::English, 'Logo design', 'From'],
    ])->with('themes');

    it('hides prices when the owner turns them off', function (string $theme): void {
        Service::factory()->priced(PriceType::Fixed, 150000)->create(['name' => ['en' => 'Logo design']]);

        expect(renderSection($theme, 'services', Locale::English, ['show_prices' => false]))->toContain('Logo design')->not->toContain('1,500');
    })->with('themes');

    it('shows only the services the binding picks', function (string $theme): void {
        $picked = Service::factory()->create(['name' => ['en' => 'Picked']]);
        Service::factory()->create(['name' => ['en' => 'Other']]);

        expect(renderSection($theme, 'services', Locale::English, binding: ['source' => 'catalog.services', 'ids' => [$picked->id], 'limit' => 6]))
            ->toContain('Picked')->not->toContain('Other');
    })->with('themes');

    it('is left out without services, except in the preview', function (string $theme): void {
        expect(renderSection($theme, 'services', Locale::English))->toBe('')
            ->and(renderSection($theme, 'services', Locale::English, preview: true))->toContain('Add your services');
    })->with('themes');
});

describe('contact', function (): void {
    it('labels the form in the page language', function (Locale $locale, array $words, string $theme): void {
        expect(renderSection($theme, 'contact', $locale))->toContain(...$words);
    })->with([
        'Arabic' => [Locale::Arabic, ['الاسم', 'رسالتك', 'إرسال']],
        'English' => [Locale::English, ['Name', 'Your message', 'Send']],
    ])->with('themes');

    it('shows the public email and phone only when the owner chooses to', function (string $theme): void {
        ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com', 'public_phone' => '+20 100 123 4567']);

        expect(renderSection($theme, 'contact', Locale::English, ['show_email' => true, 'show_phone' => false]))
            ->toContain('mailto:sara@example.com')->not->toContain('tel:')
            ->and(renderSection($theme, 'contact', Locale::English, ['show_email' => false, 'show_phone' => true]))
            ->toContain('href="tel:+201001234567"')->not->toContain('mailto:');
    })->with('themes');

    it('keeps the email and phone left to right, on the start side of an Arabic page, wrapping a long address', function (string $theme): void {
        ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com', 'public_phone' => '+20 100 123 4567']);

        preg_match_all('#<a href="(?:mailto|tel):[^"]*" dir="ltr" class="([^"]*)"#', renderSection($theme, 'contact', Locale::Arabic, ['show_email' => true, 'show_phone' => true]), $links);

        expect($links[1])->toHaveCount(2)
            ->each->toContain('w-fit', 'max-w-full', 'wrap-anywhere');
    })->with('themes');

    it('prints the Executive email and phone in the text colour of its navy band, underlined in the accent', function (): void {
        ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com']);

        preg_match('#<a href="mailto:sara@example.com" dir="ltr" class="([^"]*)"#', renderSection('executive', 'contact', Locale::English, ['show_email' => true]), $link);

        expect($link[1] ?? '')->toContain('text-on-primary', 'decoration-accent')->not->toContain('text-accent');
    });

    it('prints the Modern email and phone in the accent shade made for text, readable on a light tone too', function (): void {
        ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com']);

        preg_match('#<a href="mailto:sara@example.com" dir="ltr" class="([^"]*)"#', renderSection('modern', 'contact', Locale::English, ['show_email' => true]), $link);

        expect($link[1] ?? '')->toContain('text-accent-ink')->not->toMatch('/\btext-accent(?!-)/');
    });

    it('keeps the form closed until lead intake exists and says so in the preview', function (string $theme): void {
        expect(renderSection($theme, 'contact', Locale::English))->toContain('disabled')->not->toContain('once the website is published')
            ->and(renderSection($theme, 'contact', Locale::English, preview: true))->toContain('once the website is published');
    })->with('themes');
});

describe('social links and footer', function (): void {
    it('links the profile accounts and signs the page with the owner name', function (Locale $locale, string $name, string $title, string $theme): void {
        ProfessionalProfile::factory()->create(['social_links' => [['platform' => 'linkedin', 'url' => 'https://linkedin.com/in/sara']]]);

        expect(renderSection($theme, 'social', $locale))
            ->toContain($title, 'href="https://linkedin.com/in/sara"', 'rel="me noopener noreferrer"', '© '.now()->year.' '.$name);
    })->with([
        'Arabic' => [Locale::Arabic, 'سارة منصور', 'تابعني'],
        'English' => [Locale::English, 'Sara Mansour', 'Follow me'],
    ])->with('themes');

    it('asks for links only in the preview', function (string $theme): void {
        ProfessionalProfile::factory()->create();

        expect(renderSection($theme, 'social', Locale::English))->not->toContain('Follow me', 'Add your links')
            ->and(renderSection($theme, 'social', Locale::English, preview: true))->toContain('Add your links');
    })->with('themes');
});

describe('section wrapper', function (): void {
    it('prints the anchor, the tone and the section id on every section', function (string $type, string $theme): void {
        ProfessionalProfile::factory()->create(['social_links' => [['platform' => 'linkedin', 'url' => 'https://linkedin.com/in/sara']]]);
        Service::factory()->create();
        Experience::factory()->create();
        Education::factory()->create();
        Skill::factory()->create();
        Project::factory()->create();
        Certification::factory()->create();

        expect(renderSection($theme, $type, Locale::English, settings: ['tone' => 'brand']))
            ->toMatch('/^\s*<(section|footer) id="'.$type.'" data-tone="brand" data-section-id="01JTESTSECTION0000000000000"/');
    })->with(['hero', 'about', 'services', 'contact', 'social', 'experience', 'education', 'skills', 'projects', 'certifications', 'pricing', 'custom_content', 'process', 'team', 'hero_slider'])->with('themes');
});
