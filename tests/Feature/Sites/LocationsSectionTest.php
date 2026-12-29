<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Models\Location;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Themes\Themes;

/*
 * The Location and Working Hours section (P3-15, S13-02): the profile's locations as cards
 * or a compact list, in every theme and both languages. Today's row is never marked by the
 * server (pages are cached); every row carries its weekdays and the website's time zone so
 * the browser marks it.
 */

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
});

/**
 * Renders the section from its defaults while the dashboard is in the other language, so a
 * word in the wrong language shows up.
 *
 * @param  array<string, mixed>|null  $binding
 */
function renderLocationsSection(string $theme, string $variant, Locale $locale, bool $preview = false, ?array $binding = null): string
{
    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');

    $sectionType = app(SectionRegistry::class)->find('locations');
    $section = (new PageSection)->forceFill([
        'id' => '01JTESTSECTION0000000000000',
        'type' => 'locations',
        'variant' => $variant,
        'schema_version' => 1,
        'content' => [$locale->value => (array) $sectionType?->defaults($locale, 'doctor')],
        'binding' => $binding ?? $sectionType?->defaultBinding(),
        'settings' => [],
        'is_visible' => true,
    ]);

    return (string) app(SectionRenderer::class)->render($theme, $section, new SiteContext($locale, null, $preview))?->toHtml();
}

dataset('locations themes', fn (): array => collect(Themes::all())
    ->mapWithKeys(fn (Theme $theme): array => [$theme->key => [$theme->key]])
    ->put('shared views', ['without-views'])
    ->all());

dataset('locations layouts', ['cards' => ['cards'], 'list' => ['list']]);

dataset('locations languages', [
    'Arabic' => [Locale::Arabic, ['أين تجدوننا', 'عيادة المعادي', '١٢ شارع ٩، المعادي، القاهرة', 'افتح على الخريطة', 'مواعيد العمل', 'السبت', 'الجمعة', 'مغلق', '10:00 – 14:00 · 17:00 – 21:00', 'اليوم'], 'Maadi clinic'],
    'English' => [Locale::English, ['Where to find us', 'Maadi clinic', '12 Road 9, Maadi, Cairo', 'Open in maps', 'Working hours', 'Saturday', 'Friday', 'Closed', '10:00 AM – 2:00 PM · 5:00 PM – 9:00 PM', 'Today'], 'عيادة المعادي'],
]);

it('shows each location with its address, phone, map link and hours in every layout and theme', function (string $variant, Locale $locale, array $words, string $otherName, string $theme): void {
    Location::factory()->create();

    expect(renderLocationsSection($theme, $variant, $locale))
        ->toMatch('/^\s*<section id="locations" data-tone="default" data-section-id="01JTESTSECTION0000000000000"/')
        ->toContain(...$words)
        ->toContain('href="tel:+201012345678"', '+20 10 12345678', 'href="https://maps.google.com/?q=Maadi+Cairo"', 'target="_blank"', 'data-timezone="Africa/Cairo"', 'x-data="siteOpeningHours(')
        ->not->toContain($otherName);
})->with('locations layouts')->with('locations languages')->with('locations themes');

it('never marks today on the server, leaving it to the browser in the website time zone', function (string $variant): void {
    $this->workspace->update(['timezone' => 'Asia/Riyadh']);
    enterWorkspace($this->workspace->refresh());
    Location::factory()->create();

    $html = renderLocationsSection('without-views', $variant, Locale::English);

    expect($html)
        ->toContain('data-timezone="Asia/Riyadh"', 'data-iso-days="6"', 'data-iso-days="5"')
        ->not->toContain('aria-current')
        ->not->toMatch('/\sdata-today[\s=>]/');
})->with('locations layouts');

it('lists every day on its own in cards and joins days with the same hours in the list', function (): void {
    Location::factory()->create();

    expect(renderLocationsSection('without-views', 'cards', Locale::English))
        ->toContain('data-iso-days="1"', 'data-iso-days="4"', 'Monday', 'Thursday')
        ->not->toContain('Monday – Thursday');

    expect(renderLocationsSection('without-views', 'list', Locale::English))
        ->toContain('data-iso-days="1,2,3,4"', 'Monday – Thursday', 'data-iso-days="6"', 'data-iso-days="7"', 'data-iso-days="5"');

    expect(renderLocationsSection('without-views', 'list', Locale::Arabic))
        ->toContain('من الاثنين إلى الخميس');
});

it('leaves out the hours of a location that publishes none', function (): void {
    Location::factory()->withoutHours()->create();

    expect(renderLocationsSection('without-views', 'cards', Locale::English))
        ->toContain('Maadi clinic', '12 Road 9, Maadi, Cairo')
        ->not->toContain('Working hours', 'data-iso-days');
});

it('shows only the chosen locations, in the owner order', function (): void {
    Location::factory()->create(['name' => ['en' => 'Second branch'], 'sort_order' => 2]);
    $first = Location::factory()->create(['name' => ['en' => 'Main branch'], 'sort_order' => 1]);

    expect(renderLocationsSection('without-views', 'cards', Locale::English))
        ->toMatch('/Main branch.*Second branch/s');

    expect(renderLocationsSection('without-views', 'cards', Locale::English, binding: ['source' => 'profile.locations', 'ids' => [$first->id], 'limit' => 6]))
        ->toContain('Main branch')
        ->not->toContain('Second branch');
});

it('is left out of a public page without locations, and says where to add them in the preview', function (string $variant): void {
    Location::factory()->onlyIn('ar')->create();

    expect(renderLocationsSection('without-views', $variant, Locale::English))->toBe('')
        ->and(renderLocationsSection('without-views', $variant, Locale::English, preview: true))
        ->toContain('Add your locations in your Profile, in the language of this page, to show them here.');
})->with('locations layouts');
