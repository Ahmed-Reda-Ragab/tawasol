<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Profile\Contracts\ProfileReader;
use App\Modules\Profile\Models\ProfessionalProfile;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\SectionRenderer;
use App\Modules\Sites\Services\ThemeRegistry;
use Illuminate\Support\Str;

/*
 * The page chrome (P2-08): the header layout, the sticky header, the footer and the button
 * style, chosen in the style panel, stored per theme in websites.theme like the colours,
 * and drawn by every theme layout in both languages.
 */

beforeEach(function (): void {
    $this->workspace = enterWorkspace();
    $this->actingAs($this->workspace->owner);
    $this->website = Website::factory()->create();
});

/**
 * A full style panel submission for the Minimal theme, with some choices replaced.
 *
 * @param  array<string, mixed>  $choices
 * @return array<string, mixed>
 */
function chromeStyleChoices(array $choices = []): array
{
    return ['palette' => 'default', 'font_pair' => 'default', 'radius' => 'soft', ...$choices];
}

/**
 * A stored section of a real type with its defaults in both languages.
 */
function chromeSection(string $type): PageSection
{
    $sectionType = app(SectionRegistry::class)->find($type);

    return (new PageSection)->forceFill([
        'id' => (string) Str::ulid(),
        'type' => $type,
        'variant' => $sectionType?->variants()[0],
        'schema_version' => 1,
        'content' => collect(Locale::cases())->mapWithKeys(fn (Locale $locale): array => [
            $locale->value => (array) $sectionType?->defaults($locale, 'freelancer'),
        ])->all(),
        'binding' => $sectionType?->defaultBinding(),
        'settings' => null,
        'is_visible' => true,
    ]);
}

/**
 * A whole page of $theme in $locale with the chrome $overrides: a hero, about, contact and
 * social section, and a link to the page in the other language.
 *
 * @param  array<string, mixed>  $overrides
 */
function chromePage(string $theme, Locale $locale, array $overrides = []): string
{
    if (! ProfessionalProfile::query()->exists()) {
        ProfessionalProfile::factory()->create();
    }

    app()->setLocale($locale === Locale::Arabic ? 'en' : 'ar');
    $other = $locale === Locale::Arabic ? Locale::English : Locale::Arabic;
    $site = new SiteContext($locale, app(ProfileReader::class)->current($locale));
    $sections = array_map(chromeSection(...), ['hero', 'about', 'contact', 'social']);

    return view('sites.page', [
        'theme' => app(ThemeRegistry::class)->findOrDefault($theme)->withOverrides($overrides),
        'site' => $site,
        'websiteName' => 'Studio Sara',
        'sections' => app(SectionRenderer::class)->renderSections($theme, $sections, $site),
        'previewBar' => null,
        'languageLinks' => [['locale' => $other, 'url' => 'https://sara.test/'.$other->value]],
    ])->render();
}

/**
 * The opening tag of the page's menu button, or null when it has none.
 */
function chromeMenuButton(string $html): ?string
{
    return preg_match('/<button[^>]*data-menu-button[^>]*>/s', $html, $match) === 1 ? $match[0] : null;
}

it('keeps each theme\'s own look until the owner changes it', function (string $theme, array $chrome): void {
    expect(app(ThemeRegistry::class)->findOrDefault($theme)->chrome())->toBe($chrome)
        ->and(chromePage($theme, Locale::English))->toContain(
            'data-header="'.$chrome['header'].'" data-header-sticky="'.($chrome['sticky_header'] ? 'on' : 'off').'" data-buttons="'.$chrome['buttons'].'"',
        );
})->with([
    'minimal' => ['minimal', ['header' => 'start', 'sticky_header' => true, 'footer' => 'simple', 'buttons' => 'solid']],
    'modern' => ['modern', ['header' => 'start', 'sticky_header' => true, 'footer' => 'simple', 'buttons' => 'solid']],
    'executive' => ['executive', ['header' => 'start', 'sticky_header' => false, 'footer' => 'simple', 'buttons' => 'solid']],
    'vcard' => ['vcard', ['header' => 'start', 'sticky_header' => false, 'footer' => 'simple', 'buttons' => 'solid']],
    'tech' => ['tech', ['header' => 'start', 'sticky_header' => true, 'footer' => 'columns', 'buttons' => 'solid']],
]);

it('draws a centred header, a footer in columns and outline buttons in every theme', function (string $theme, string $centred, Locale $locale): void {
    $html = chromePage($theme, $locale, ['header' => 'centered', 'sticky_header' => false, 'footer' => 'columns', 'buttons' => 'outline']);
    $other = $locale === Locale::Arabic ? Locale::English : Locale::Arabic;

    expect($html)
        ->toContain('<html lang="'.$locale->value.'" dir="'.$locale->direction().'">')
        ->toContain('data-header="centered" data-header-sticky="off" data-buttons="outline"')
        ->toContain($centred, 'data-site-footer="columns"', __('site.layout.footer_contact', [], $locale->value), 'site-button')
        ->toContain('hreflang="'.$other->value.'"', 'lang="'.$other->value.'"', 'dir="'.$other->direction().'"', 'data-language-link', $other->nativeName())
        ->not->toContain('sticky top-0');
})->with([
    'minimal' => ['minimal', 'flex w-full items-center justify-between gap-4 sm:justify-center'],
    'modern' => ['modern', 'md:justify-center md:pe-5'],
    'executive' => ['executive', 'flex w-full items-center justify-between gap-4 md:justify-center'],
    'vcard' => ['vcard', 'flex min-w-0 flex-1 gap-1 overflow-x-auto justify-center'],
    'tech' => ['tech', 'lg:flex-col lg:justify-center'],
])->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

it('opens every page with one skip link to the main content, in the page language', function (string $theme, Locale $locale): void {
    $html = chromePage($theme, $locale);

    expect(preg_match('/<body[^>]*>\s*(<a\b[^>]*>[^<]*<\/a>)/', $html, $first))->toBe(1)
        ->and($first[1])->toContain('href="#top"', 'data-skip-link', 'focus:not-sr-only', '>'.__('site.layout.skip', [], $locale->value).'<')
        ->and(substr_count($html, 'data-skip-link'))->toBe(1)
        ->and(substr_count($html, '<main id="top"'))->toBe(1);
})->with(['minimal', 'modern', 'executive', 'vcard', 'tech'])->with([
    'Arabic' => [Locale::Arabic],
    'English' => [Locale::English],
]);

it('keeps the header at the top of the screen only when asked', function (string $theme): void {
    expect(chromePage($theme, Locale::Arabic, ['sticky_header' => true]))->toContain('sticky top-0', 'data-header-sticky="on"')
        ->and(chromePage($theme, Locale::Arabic, ['sticky_header' => false]))->not->toContain('sticky top-0')->toContain('data-header-sticky="off"');
})->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

it('opens the menu from a button on every screen in the minimal header', function (string $theme, ?string $responsive): void {
    $start = chromeMenuButton(chromePage($theme, Locale::English, ['header' => 'start']));
    $minimal = chromePage($theme, Locale::English, ['header' => 'minimal']);

    expect(chromeMenuButton($minimal))->not->toBeNull()->not->toContain('sm:hidden', 'md:hidden', 'lg:hidden')
        ->and($minimal)->toContain('aria-controls="site-menu"', 'id="site-menu"')
        ->and(preg_match('/<[a-z]+ id="site-menu"[^>]*>/s', $minimal, $panel))->toBe(1)
        ->and($panel[0])->not->toContain('sm:hidden', 'md:hidden', 'lg:hidden');

    if ($responsive === null) {
        expect($start)->toBeNull();
    } else {
        expect($start)->toContain($responsive);
    }
})->with([
    'minimal' => ['minimal', 'sm:hidden'],
    'modern' => ['modern', 'md:hidden'],
    'executive' => ['executive', 'md:hidden'],
    'vcard' => ['vcard', null],
    'tech' => ['tech', 'lg:hidden'],
]);

it('leaves the end of the page to the social section in the simple footer', function (string $theme): void {
    expect(chromePage($theme, Locale::English, ['footer' => 'simple']))
        ->toContain('id="social"')
        ->not->toContain('data-site-footer', __('site.layout.footer_contact', [], 'en'));
})->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

it('closes the footer in columns with the social section, drawn once', function (string $theme): void {
    $html = chromePage($theme, Locale::Arabic, ['footer' => 'columns']);

    expect(substr_count($html, 'id="social"'))->toBe(1)
        ->and(strpos($html, 'data-site-footer="columns"'))->toBeLessThan(strpos($html, 'id="social"'));
})->with(['minimal', 'modern', 'executive', 'vcard', 'tech']);

it('refuses chrome the themes do not offer', function (array $overrides): void {
    app(ThemeRegistry::class)->findOrDefault('minimal')->withOverrides($overrides);
})->throws(InvalidArgumentException::class)->with([
    'an unknown header' => [['header' => 'left']],
    'a header that is not a string' => [['header' => ['start']]],
    'a sticky header that is not a boolean' => [['sticky_header' => 'yes']],
    'an unknown footer' => [['footer' => 'mega']],
    'an unknown button style' => [['buttons' => 'ghost']],
]);

it('offers the header, footer and button choices with the theme\'s own selected', function (): void {
    $this->get(route('websites.style.edit', $this->website))
        ->assertOk()
        ->assertViewHas('chrome', ['header' => 'start', 'sticky_header' => true, 'footer' => 'simple', 'buttons' => 'solid'])
        ->assertSeeInOrder([__('style.header.start'), __('style.header.centered'), __('style.header.minimal')])
        ->assertSee(__('style.fields.sticky_header_label'))
        ->assertSeeInOrder([__('style.footer.simple'), __('style.footer.columns')])
        ->assertSeeInOrder([__('style.buttons.solid'), __('style.buttons.outline'), __('style.buttons.pill')])
        ->assertSee('name="header"', false)
        ->assertSee('name="sticky_header"', false)
        ->assertSee('name="footer"', false)
        ->assertSee('name="buttons"', false);
});

it('saves the chosen chrome under the current theme', function (): void {
    $this->put(route('websites.style.update', $this->website), chromeStyleChoices(['header' => 'centered', 'sticky_header' => '0', 'footer' => 'columns', 'buttons' => 'pill']))
        ->assertRedirect(route('websites.style.edit', $this->website))
        ->assertSessionHasNoErrors();

    expect($this->website->fresh()->theme)->toEqual(['minimal' => ['header' => 'centered', 'sticky_header' => false, 'footer' => 'columns', 'buttons' => 'pill']]);

    $this->get(route('websites.preview', $this->website))
        ->assertOk()
        ->assertSee('data-header="centered" data-header-sticky="off" data-buttons="pill"', false);
});

it('stores nothing for the theme\'s own chrome', function (): void {
    $this->put(route('websites.style.update', $this->website), chromeStyleChoices(['header' => 'start', 'sticky_header' => '1', 'footer' => 'simple', 'buttons' => 'solid']))
        ->assertSessionHasNoErrors();

    expect($this->website->fresh()->theme)->toBeNull();
});

it('rejects a header, footer or button style the panel does not offer and saves nothing', function (array $choices, string $field): void {
    $this->from(route('websites.style.edit', $this->website))
        ->put(route('websites.style.update', $this->website), chromeStyleChoices($choices))
        ->assertRedirect(route('websites.style.edit', $this->website))
        ->assertSessionHasErrors($field);

    expect($this->website->fresh()->theme)->toBeNull();
})->with([
    'an unknown header' => [['header' => 'left'], 'header'],
    'an empty header' => [['header' => ''], 'header'],
    'a header in a list' => [['header' => ['start']], 'header'],
    'markup for a header' => [['header' => '"><script>alert(1)</script>'], 'header'],
    'a sticky header that is not a boolean' => [['sticky_header' => 'maybe'], 'sticky_header'],
    'an unknown footer' => [['footer' => 'mega'], 'footer'],
    'an unknown button style' => [['buttons' => 'ghost'], 'buttons'],
    'CSS for a button style' => [['buttons' => 'pill;}body{display:none'], 'buttons'],
]);

it('previews unsaved chrome without saving it', function (): void {
    $this->get(route('websites.preview', ['website' => $this->website, 'embed' => 1, 'style' => ['header' => 'minimal', 'sticky_header' => '0', 'footer' => 'columns', 'buttons' => 'outline']]))
        ->assertOk()
        ->assertSee('data-header="minimal" data-header-sticky="off" data-buttons="outline"', false);

    expect($this->website->fresh()->theme)->toBeNull();
});

it('draws the theme\'s own chrome for an unchecked value and keeps the valid ones', function (): void {
    $this->website->update(['theme' => ['minimal' => ['header' => 'left', 'buttons' => 'pill']]]);

    $this->get(route('websites.preview', $this->website))
        ->assertOk()
        ->assertSee('data-header="start" data-header-sticky="on" data-buttons="pill"', false);

    $response = $this->get(route('websites.preview', ['website' => $this->website, 'embed' => 1, 'style' => ['header' => '"><script>alert(1)</script>', 'buttons' => 'ghost']]))
        ->assertOk()
        ->assertSee('data-header="start"', false);

    expect($response->getContent())->not->toContain('<script>alert(1)</script>');
});
