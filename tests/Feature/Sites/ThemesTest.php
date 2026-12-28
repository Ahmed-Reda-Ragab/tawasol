<?php

declare(strict_types=1);

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;

/**
 * A theme that passes validation, with one part replaced.
 *
 * @param  array<string, mixed>  $overrides
 */
function makeTheme(array $overrides = []): Theme
{
    $parts = [
        'key' => 'sample',
        'colors' => array_fill_keys(Theme::COLOR_TOKENS, '#123abc'),
        'fonts' => ['heading' => 'amiri', 'body' => 'tajawal'],
        'radius' => '0.5rem',
        ...$overrides,
    ];

    return new Theme($parts['key'], $parts['colors'], $parts['fonts'], $parts['radius']);
}

it('gives every theme a layout, a view for every section variant, a stylesheet and a name in both languages', function (): void {
    $missing = [];

    foreach (app(ThemeRegistry::class)->all() as $theme) {
        $views = ["sites.themes.{$theme->key}.layout"];

        foreach (app(SectionRegistry::class)->all() as $type) {
            foreach ($type->variants() as $variant) {
                $views[] = "sites.themes.{$theme->key}.sections.{$type->key()}.{$variant}";
            }
        }

        foreach ($views as $view) {
            if (! view()->exists($view)) {
                $missing[] = $view;
            }
        }

        if (! is_file(base_path($theme->stylesheet()))) {
            $missing[] = $theme->stylesheet();
        }

        foreach (['ar', 'en'] as $locale) {
            if (! trans()->hasForLocale("themes.{$theme->key}.name", $locale) || ! trans()->hasForLocale("themes.{$theme->key}.description", $locale)) {
                $missing[] = "lang/{$locale}/themes.php [{$theme->key}]";
            }
        }
    }

    expect(app(ThemeRegistry::class)->all())->toHaveKeys(['minimal', 'modern', 'executive', 'vcard'])
        ->and($missing)->toBe([]);
});

it('prints the theme tokens as the CSS variables the site stylesheets read', function (): void {
    $css = makeTheme(['colors' => [...array_fill_keys(Theme::COLOR_TOKENS, '#123abc'), 'primary' => '#8b5cf6']])->cssVariables();

    expect($css)->toStartWith(':root{')
        ->toContain('--site-primary: #8b5cf6', '--site-bg: #123abc', '--site-font-heading: var(--font-amiri)', '--site-font-body: var(--font-tajawal)', '--site-radius: 0.5rem');
});

it('loads each font once, even when headings and body share it', function (): void {
    expect(makeTheme(['fonts' => ['heading' => 'amiri', 'body' => 'amiri']])->fontAliases())->toBe(['amiri'])
        ->and(makeTheme()->fontAliases())->toBe(['amiri', 'tajawal']);
});

it('refuses tokens that could break out of the page style block', function (array $overrides): void {
    makeTheme($overrides);
})->throws(InvalidArgumentException::class)->with([
    'a key with a path in it' => [['key' => '../minimal']],
    'a missing colour' => [['colors' => array_fill_keys(['primary', 'accent'], '#123abc')]],
    'a colour that is not hex' => [['colors' => [...array_fill_keys(Theme::COLOR_TOKENS, '#123abc'), 'ink' => 'red;}body{display:none']]],
    'a font alias with CSS in it' => [['fonts' => ['heading' => 'amiri), url(x', 'body' => 'tajawal']]],
    'a missing body font' => [['fonts' => ['heading' => 'amiri']]],
    'a radius that is not in rem' => [['radius' => '1rem;}']],
]);

it('falls back to the default theme for a key it does not know', function (): void {
    expect(app(ThemeRegistry::class)->find('removed-theme'))->toBeNull()
        ->and(app(ThemeRegistry::class)->findOrDefault('removed-theme')->key)->toBe('minimal');
});

it('refuses to register two themes with the same key', function (): void {
    app(ThemeRegistry::class)->register(makeTheme(['key' => 'modern']));
})->throws(InvalidArgumentException::class, 'already registered');
