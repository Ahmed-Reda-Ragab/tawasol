<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Catalog\Enums\PriceType;
use App\Modules\Catalog\Models\Service;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;

beforeEach(function (): void {
    enterWorkspace();
});

/**
 * Renders one section with the Minimal theme, starting from its defaults, while the
 * dashboard is in the other language, so any word in the wrong language shows up.
 *
 * @param  array<string, mixed>  $content
 */
function renderMinimal(string $type, Locale $locale, array $content = [], bool $preview = false, ?array $binding = null): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $sectionType = app(SectionRegistry::class)->find($type);
    $section = (new PageSection)->forceFill([
        'type' => $type,
        'variant' => $sectionType?->variants()[0],
        'schema_version' => 1,
        'content' => [$locale->value => [...(array) $sectionType?->defaults($locale, 'freelancer'), ...$content]],
        'binding' => $binding ?? $sectionType?->defaultBinding(),
        'is_visible' => true,
    ]);

    $site = new SiteContext($locale, app(ProfileReader::class)->current($locale), $preview);

    return (string) app(SectionRenderer::class)->render('minimal', $section, $site)?->toHtml();
}

$languages = [
    'Arabic' => [Locale::Arabic, 'سارة منصور', 'مصممة هويات بصرية', 'تواصل معي'],
    'English' => [Locale::English, 'Sara Mansour', 'Brand identity designer', 'Get in touch'],
];

describe('hero', function () use ($languages): void {
    it('falls back to the profile name and headline in the page language', function (Locale $locale, string $name, string $headline, string $button): void {
        ProfessionalProfile::factory()->create();

        $html = renderMinimal('hero', $locale);

        expect($html)->toContain($name, $headline, $button, 'href="#contact"');
    })->with($languages);

    it('shows the owner\'s own title and escapes it', function (): void {
        ProfessionalProfile::factory()->create();

        $html = renderMinimal('hero', Locale::English, ['title' => '<img src=x onerror=alert(1)>']);

        expect($html)->toContain('&lt;img src=x onerror=alert(1)&gt;')->not->toContain('<img src=x')->not->toContain('Sara Mansour</h1>');
    });
});

describe('about', function (): void {
    it('shows the profile bio when the section has no text of its own', function (Locale $locale, string $bio): void {
        ProfessionalProfile::factory()->create();

        expect(renderMinimal('about', $locale))->toContain($bio);
    })->with([
        'Arabic' => [Locale::Arabic, 'أساعد الشركات الناشئة'],
        'English' => [Locale::English, 'I help startups'],
    ]);

    it('purifies stored rich text again when it is shown', function (): void {
        $html = renderMinimal('about', Locale::English, ['body' => '<p>Hello <strong>there</strong><script>steal()</script></p>']);

        expect($html)->toContain('<p>Hello <strong>there</strong></p>')->not->toContain('script');
    });

    it('is left out when there is nothing to say, except in the preview', function (): void {
        expect(renderMinimal('about', Locale::English))->toBe('')
            ->and(renderMinimal('about', Locale::Arabic, preview: true))->toContain('اكتب نبذة هنا');
    });
});

describe('services', function (): void {
    it('lists active catalog services with prices in the page language', function (Locale $locale, string $name, string $price): void {
        Service::factory()->priced(PriceType::StartingAt, 150000)->create(['name' => ['ar' => 'تصميم شعار', 'en' => 'Logo design']]);
        Service::factory()->inactive()->create(['name' => ['ar' => 'متوقفة', 'en' => 'Paused']]);

        expect(renderMinimal('services', $locale))->toContain($name, $price)->not->toContain('Paused', 'متوقفة');
    })->with([
        'Arabic' => [Locale::Arabic, 'تصميم شعار', 'يبدأ من'],
        'English' => [Locale::English, 'Logo design', 'From'],
    ]);

    it('hides prices when the owner turns them off', function (): void {
        Service::factory()->priced(PriceType::Fixed, 150000)->create(['name' => ['en' => 'Logo design']]);

        expect(renderMinimal('services', Locale::English, ['show_prices' => false]))->toContain('Logo design')->not->toContain('1,500');
    });

    it('shows only the services the binding picks', function (): void {
        $picked = Service::factory()->create(['name' => ['en' => 'Picked']]);
        Service::factory()->create(['name' => ['en' => 'Other']]);

        expect(renderMinimal('services', Locale::English, binding: ['source' => 'catalog.services', 'ids' => [$picked->id], 'limit' => 6]))
            ->toContain('Picked')->not->toContain('Other');
    });

    it('is left out without services, except in the preview', function (): void {
        expect(renderMinimal('services', Locale::English))->toBe('')
            ->and(renderMinimal('services', Locale::English, preview: true))->toContain('Add your services');
    });
});

describe('contact', function (): void {
    it('labels the form in the page language', function (Locale $locale, array $words): void {
        expect(renderMinimal('contact', $locale))->toContain(...$words);
    })->with([
        'Arabic' => [Locale::Arabic, ['الاسم', 'رسالتك', 'إرسال']],
        'English' => [Locale::English, ['Name', 'Your message', 'Send']],
    ]);

    it('shows the public email and phone only when the owner chooses to', function (): void {
        ProfessionalProfile::factory()->create(['public_email' => 'sara@example.com', 'public_phone' => '+20 100 123 4567']);

        expect(renderMinimal('contact', Locale::English, ['show_email' => true, 'show_phone' => false]))
            ->toContain('mailto:sara@example.com')->not->toContain('tel:')
            ->and(renderMinimal('contact', Locale::English, ['show_email' => false, 'show_phone' => true]))
            ->toContain('href="tel:+201001234567"')->not->toContain('mailto:');
    });

    it('keeps the form closed until lead intake exists and says so in the preview', function (): void {
        expect(renderMinimal('contact', Locale::English))->toContain('disabled')->not->toContain('once the website is published')
            ->and(renderMinimal('contact', Locale::English, preview: true))->toContain('once the website is published');
    });
});

describe('social links and footer', function (): void {
    it('links the profile accounts and signs the page with the owner name', function (Locale $locale, string $name, string $title): void {
        ProfessionalProfile::factory()->create(['social_links' => [['platform' => 'linkedin', 'url' => 'https://linkedin.com/in/sara']]]);

        expect(renderMinimal('social', $locale))
            ->toContain($title, 'href="https://linkedin.com/in/sara"', 'rel="me noopener noreferrer"', '© '.now()->year.' '.$name);
    })->with([
        'Arabic' => [Locale::Arabic, 'سارة منصور', 'تابعني'],
        'English' => [Locale::English, 'Sara Mansour', 'Follow me'],
    ]);

    it('asks for links only in the preview', function (): void {
        ProfessionalProfile::factory()->create();

        expect(renderMinimal('social', Locale::English))->not->toContain('Follow me', 'Add your links')
            ->and(renderMinimal('social', Locale::English, preview: true))->toContain('Add your links');
    });
});
