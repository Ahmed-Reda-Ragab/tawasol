<?php

declare(strict_types=1);

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Services\SiteThemeResolver;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Themes\Themes;
use App\Support\Color\Contrast;
use Illuminate\Support\Str;

/*
 * The owner's style on top of a theme (P1-08): Theme::withOverrides() and the
 * palettes, font pairs and radii each theme offers.
 */

function minimalTheme(): Theme
{
    return app(ThemeRegistry::class)->findOrDefault('minimal');
}

it('applies a curated palette, a font pair and a corner style', function (): void {
    $theme = minimalTheme()->withOverrides(['palette' => 'ocean', 'font_pair' => 'amiri-plex', 'radius' => 'round']);

    expect($theme->key)->toBe('minimal')
        ->and($theme->colors)->toBe(minimalTheme()->palettes['ocean'])
        ->and($theme->fonts)->toBe(['heading' => 'amiri', 'body' => 'ibm-plex-sans-arabic'])
        ->and($theme->radius)->toBe('1.5rem')
        ->and($theme->fontAliases())->toBe(['amiri', 'ibm-plex-sans-arabic'])
        ->and($theme->cssVariables())->toContain('--site-primary: #1d4ed8', '--site-base-surface: #f3f6fb', '--site-font-heading: var(--font-amiri)', '--site-radius: 1.5rem');
});

it('puts custom colours on the theme\'s own and picks the more readable text colour for the primary', function (string $primary, string $onPrimary): void {
    $theme = minimalTheme()->withOverrides(['colors' => ['primary' => $primary, 'accent' => '#B45309']]);

    expect($theme->colors)->toBe([
        ...minimalTheme()->colors,
        'primary' => strtolower($primary),
        'on-primary' => $onPrimary,
        'accent' => '#b45309',
    ]);
})->with([
    'a dark primary gets white text' => ['#1E3A5F', '#ffffff'],
    'a light primary gets near-black text' => ['#fde68a', '#111111'],
]);

it('changes nothing without overrides', function (): void {
    expect(minimalTheme()->withOverrides([]))->toEqual(minimalTheme());
});

it('refuses overrides the theme does not offer or that could break out of the page style block', function (array $overrides): void {
    minimalTheme()->withOverrides($overrides);
})->throws(InvalidArgumentException::class)->with([
    'an unknown option' => [['primary' => '#123abc']],
    'an unknown palette' => [['palette' => 'neon']],
    'another theme\'s palette' => [['palette' => 'lavender']],
    'a palette that is not a string' => [['palette' => ['ocean']]],
    'a palette and custom colours together' => [['palette' => 'ocean', 'colors' => ['primary' => '#123abc', 'accent' => '#123abc']]],
    'a named colour' => [['colors' => ['primary' => 'red', 'accent' => '#123abc']]],
    'a short hex' => [['colors' => ['primary' => '#123', 'accent' => '#123abc']]],
    'a hex without the hash' => [['colors' => ['primary' => '123abc', 'accent' => '#123abc']]],
    'a hex with a trailing newline' => [['colors' => ['primary' => "#123abc\n", 'accent' => '#123abc']]],
    'CSS after a colour' => [['colors' => ['primary' => 'red;}body{display:none', 'accent' => '#123abc']]],
    'a url() colour' => [['colors' => ['primary' => 'url(https://evil.test/x)', 'accent' => '#123abc']]],
    'an expression() colour' => [['colors' => ['primary' => '#123abc', 'accent' => 'expression(alert(1))']]],
    'a custom primary without an accent' => [['colors' => ['primary' => '#123abc']]],
    'a custom on-primary' => [['colors' => ['primary' => '#123abc', 'accent' => '#123abc', 'on-primary' => '#000000']]],
    'custom colours that are not a list of colours' => [['colors' => '#123abc']],
    'an unknown font pair' => [['font_pair' => 'comic-sans']],
    'a font pair with CSS in it' => [['font_pair' => 'plex), url(x']],
    'an unknown radius' => [['radius' => 'pill']],
    'a radius in CSS' => [['radius' => '1rem;}body{']],
]);

it('offers curated palettes that pass AA, named in both languages', function (Theme $theme): void {
    expect(count($theme->palettes))->toBeGreaterThanOrEqual(3)->toBeLessThanOrEqual(4);

    foreach (array_keys($theme->palettes) as $slug) {
        $styled = $theme->withOverrides(['palette' => $slug]);

        expect($styled->inkContrast())->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}.{$slug}: ink on bg")
            ->and($styled->onPrimaryContrast())->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}.{$slug}: on-primary on primary");

        foreach (['ar', 'en'] as $locale) {
            expect(trans()->hasForLocale("themes.{$theme->key}.palettes.{$slug}", $locale))->toBeTrue("lang/{$locale}/themes.php [{$theme->key}.palettes.{$slug}]");
        }
    }
})->with(fn (): array => Themes::all());

it('keeps its own colours readable: text at AA and the accent as a graphic', function (Theme $theme): void {
    expect($theme->inkContrast())->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}: ink on bg")
        ->and(Contrast::ratio($theme->colors['muted'], $theme->colors['bg']))->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}: muted on bg")
        ->and($theme->onPrimaryContrast())->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}: on-primary on primary")
        ->and($theme->accentContrast())->toBeGreaterThanOrEqual(Contrast::AA_GRAPHICS, "{$theme->key}: accent on bg");
})->with(fn (): array => Themes::all());

it('offers sharp, soft and round corners, one of them the theme\'s own', function (Theme $theme): void {
    expect(array_keys($theme->radii))->toBe(Theme::RADII)
        ->and($theme->radiusName())->not->toBeNull();
})->with(fn (): array => Themes::all());

it('loads every font a theme can use through vite.config.js, with Arabic and Latin glyphs', function (): void {
    $config = (string) file_get_contents(base_path('vite.config.js'));
    preg_match_all("/bunny\\('([^']+)',\\s*\\{(.*?)\\}\\)/s", $config, $declarations, PREG_SET_ORDER);

    $bundled = [];
    foreach ($declarations as [, $family, $options]) {
        if (preg_match('/subsets:\\s*\\[([^\\]]*)\\]/', $options, $subsets) === 1 && str_contains($subsets[1], "'arabic'") && str_contains($subsets[1], "'latin'")) {
            $bundled[Str::slug($family)] = $family;
        }
    }

    $used = [];
    foreach (app(ThemeRegistry::class)->all() as $theme) {
        foreach ([$theme->fonts, ...array_values($theme->fontPairs)] as $pair) {
            $used[] = $pair['heading'];
            $used[] = $pair['body'];
        }
    }

    expect(array_diff(array_unique($used), array_keys($bundled)))->toBe([])
        ->and(Themes::FONTS)->toEqual(array_intersect_key($bundled, Themes::FONTS))
        ->and(count(Themes::FONT_PAIRS))->toBeGreaterThanOrEqual(4)->toBeLessThanOrEqual(6);
});

it('refuses a palette, font pair or radius set that could break out of the page style block', function (array $parts): void {
    new Theme('sample', minimalTheme()->colors, minimalTheme()->fonts, '0.5rem', ...$parts);
})->throws(InvalidArgumentException::class)->with([
    'a palette missing a colour' => [['palettes' => ['ocean' => ['primary' => '#123abc']]]],
    'a palette with CSS in a colour' => [['palettes' => ['ocean' => [...array_fill_keys(Theme::COLOR_TOKENS, '#123abc'), 'bg' => '#fff;}body{']]]],
    'a palette slug with a space' => [['palettes' => ['deep ocean' => array_fill_keys(Theme::COLOR_TOKENS, '#123abc')]]],
    'a palette taking the custom slug' => [['palettes' => ['custom' => array_fill_keys(Theme::COLOR_TOKENS, '#123abc')]]],
    'a font pair taking the default slug' => [['fontPairs' => ['default' => ['heading' => 'amiri', 'body' => 'amiri']]]],
    'a font pair with CSS in an alias' => [['fontPairs' => ['serif' => ['heading' => 'amiri), url(x', 'body' => 'amiri']]]],
    'radii missing round' => [['radii' => ['sharp' => '0rem', 'soft' => '0.5rem']]],
    'radii with an unknown name' => [['radii' => ['sharp' => '0rem', 'soft' => '0.5rem', 'pill' => '9rem']]],
    'a radius in CSS' => [['radii' => ['sharp' => '0rem', 'soft' => '0.5rem', 'round' => '1rem;}']]],
]);

it('skips a saved part the theme no longer offers and keeps the rest', function (): void {
    $theme = app(SiteThemeResolver::class)->dress(minimalTheme(), ['palette' => 'retired', 'font_pair' => 'cairo', 'radius' => 'sharp']);

    expect($theme->colors)->toBe(minimalTheme()->colors)
        ->and($theme->fonts)->toBe(['heading' => 'cairo', 'body' => 'cairo'])
        ->and($theme->radius)->toBe('0.25rem');
});
