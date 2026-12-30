<?php

declare(strict_types=1);

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Enums\SectionTone;
use App\Modules\Sites\Services\SectionRegistry;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Themes\Themes;
use App\Support\Color\Contrast;
use Illuminate\Support\Str;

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
        if (! view()->exists("sites.themes.{$theme->key}.layout")) {
            $missing[] = "sites.themes.{$theme->key}.layout";
        }

        foreach (app(SectionRegistry::class)->all() as $type) {
            foreach ($type->variants() as $variant) {
                $own = "sites.themes.{$theme->key}.sections.{$type->key()}.{$variant}";

                if (! view()->exists($own) && ! view()->exists("sites.sections.{$type->key()}.{$variant}")) {
                    $missing[] = "{$own} or sites.sections.{$type->key()}.{$variant}";
                }
            }
        }

        $stylesheet = is_file(base_path($theme->stylesheet())) ? (string) file_get_contents(base_path($theme->stylesheet())) : null;

        if ($stylesheet === null) {
            $missing[] = $theme->stylesheet();
        } elseif (! str_contains($stylesheet, "@import './_section.css';") || ! str_contains($stylesheet, "@source '../../views/sites/sections';")) {
            $missing[] = "{$theme->stylesheet()}: the section wrapper import and the shared views source";
        }

        foreach (['ar', 'en'] as $locale) {
            if (! trans()->hasForLocale("themes.{$theme->key}.name", $locale) || ! trans()->hasForLocale("themes.{$theme->key}.description", $locale)) {
                $missing[] = "lang/{$locale}/themes.php [{$theme->key}]";
            }
        }
    }

    expect(app(ThemeRegistry::class)->all())->toHaveKeys(['minimal', 'modern', 'executive', 'vcard', 'tech'])
        ->and($missing)->toBe([]);
});

it('prints the theme tokens as the CSS variables the site stylesheets read', function (): void {
    $css = makeTheme(['colors' => [...array_fill_keys(Theme::COLOR_TOKENS, '#123abc'), 'primary' => '#8b5cf6']])->cssVariables();

    expect($css)->toStartWith(':root{')
        ->toContain('--site-primary: #8b5cf6', '--site-bg: #123abc', '--site-font-heading: var(--font-amiri)', '--site-font-body: var(--font-tajawal)', '--site-radius: 0.5rem');
});

it('prints each colour again as the base the section tones derive from', function (): void {
    $css = makeTheme(['colors' => [...array_fill_keys(Theme::COLOR_TOKENS, '#123abc'), 'primary' => '#8b5cf6']])->cssVariables();

    expect($css)->toContain('--site-base-primary: #8b5cf6', '--site-base-on-primary: #123abc');

    foreach (Theme::COLOR_TOKENS as $token) {
        expect(substr_count($css, "--site-{$token}: "))->toBe(1)
            ->and(substr_count($css, "--site-base-{$token}: "))->toBe(1);
    }
});

it('prints only validated values into the page style block', function (Theme $theme): void {
    $declarations = explode(';', Str::between($theme->cssVariables(), ':root{', '}'));

    expect($theme->cssVariables())->toStartWith(':root{')->toEndWith('}')
        ->and($declarations)->toHaveCount(count(Theme::COLOR_TOKENS) * 2 + 3)
        ->each->toMatch('/^--site-[a-z-]+: (#[0-9a-f]{6}|var\(--font-[a-z0-9-]+\), ui-sans-serif, system-ui, sans-serif|\d+(\.\d+)?rem)$/i');
})->with(fn (): array => [...Themes::all(), makeTheme()]);

it('re-maps the colours for every tone but the default in the section wrapper stylesheet', function (): void {
    $css = (string) file_get_contents(resource_path('css/sites/_section.css'));

    foreach (SectionTone::cases() as $tone) {
        expect(str_contains($css, "[data-tone='{$tone->value}'] {"))->toBe($tone !== SectionTone::Default, $tone->value);
    }
});

it('keeps every text colour of the brand tone at AA on its page and cards, in every theme and palette', function (Theme $theme): void {
    $css = (string) file_get_contents(resource_path('css/sites/_section.css'));
    preg_match("/\[data-tone='brand'\] \{(.*?)\}/s", $css, $block);
    preg_match_all('/--site-([a-z-]+): var\(--site-base-([a-z-]+)\);/', $block[1] ?? '', $plain, PREG_SET_ORDER);
    $tokens = array_column($plain, 2, 1);

    expect($tokens)->toHaveKeys(['bg', 'surface', 'ink', 'muted', 'accent']);

    foreach ([null, ...array_keys($theme->palettes)] as $palette) {
        $colors = ($palette === null ? $theme : $theme->withOverrides(['palette' => $palette]))->colors;

        foreach (['ink', 'muted', 'accent'] as $text) {
            foreach (['bg', 'surface'] as $background) {
                expect(Contrast::ratio($colors[$tokens[$text]], $colors[$tokens[$background]]))
                    ->toBeGreaterThanOrEqual(Contrast::AA_TEXT, "{$theme->key}.".($palette ?? 'default').": {$text} on {$background}");
            }
        }
    }
})->with(fn (): array => Themes::all());

/**
 * A colour mixed in OKLab like CSS color-mix(in oklab, $first $weight, $second), for opaque
 * sRGB colours, clamped back into sRGB.
 */
function themesTestMix(string $first, string $second, float $weight): string
{
    $toLinear = static fn (float $channel): float => $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
    $toOklab = static function (string $hex) use ($toLinear): array {
        [$red, $green, $blue] = array_map(static fn (string $pair): float => $toLinear(hexdec($pair) / 255), str_split(ltrim($hex, '#'), 2));
        $long = (0.4122214708 * $red + 0.5363325363 * $green + 0.0514459929 * $blue) ** (1 / 3);
        $medium = (0.2119034982 * $red + 0.6806995451 * $green + 0.1073969566 * $blue) ** (1 / 3);
        $short = (0.0883024619 * $red + 0.2817188376 * $green + 0.6299787005 * $blue) ** (1 / 3);

        return [
            0.2104542553 * $long + 0.7936177850 * $medium - 0.0040720468 * $short,
            1.9779984951 * $long - 2.4285922050 * $medium + 0.4505937099 * $short,
            0.0259040371 * $long + 0.7827717662 * $medium - 0.8086757660 * $short,
        ];
    };

    $a = $toOklab($first);
    $b = $toOklab($second);
    [$lightness, $greenRed, $blueYellow] = array_map(static fn (int $axis): float => $a[$axis] * $weight + $b[$axis] * (1 - $weight), [0, 1, 2]);

    $long = ($lightness + 0.3963377774 * $greenRed + 0.2158037573 * $blueYellow) ** 3;
    $medium = ($lightness - 0.1055613458 * $greenRed - 0.0638541728 * $blueYellow) ** 3;
    $short = ($lightness - 0.0894841775 * $greenRed - 1.2914855480 * $blueYellow) ** 3;
    $linear = [
        4.0767416621 * $long - 3.3077115913 * $medium + 0.2309699292 * $short,
        -1.2684380046 * $long + 2.6097574011 * $medium - 0.3413193965 * $short,
        -0.0041960863 * $long - 0.7034186147 * $medium + 1.7076147010 * $short,
    ];

    return '#'.implode('', array_map(static function (float $channel): string {
        $channel = max(0.0, min(1.0, $channel));
        $encoded = $channel <= 0.0031308 ? 12.92 * $channel : 1.055 * ($channel ** (1 / 2.4)) - 0.055;

        return sprintf('%02x', (int) round($encoded * 255));
    }, $linear));
}

/**
 * The value of a site colour declaration, read the way the browser does: var(--site-base-X)
 * is the theme's colour X, var(--site-X) the colour X where it is used, and color-mix(in oklab,
 * A N%, B) mixes two of them; the share may itself be a var(--site-X, N%) set by the tone.
 *
 * @param  array<string, string>  $base
 * @param  array<string, string>  $current
 */
function themesTestCssColor(string $value, array $base, array $current): string
{
    $value = (string) preg_replace_callback('/var\(--site-([a-z-]+),\s*(\d+%)\)/', static fn (array $share): string => $current[$share[1]] ?? $share[2], $value);
    $reference = '\s*var\(--site-(base-)?([a-z-]+)\)\s*';
    $resolve = static fn (string $isBase, string $token): string => $isBase !== '' ? $base[$token] : $current[$token];

    if (preg_match("/^{$reference}$/", $value, $plain) === 1) {
        return $resolve($plain[1], $plain[2]);
    }

    if (preg_match("/^color-mix\(in oklab,{$reference}(\d+)%,{$reference}\)$/", $value, $mix) === 1) {
        return themesTestMix($resolve($mix[1], $mix[2]), $resolve($mix[4], $mix[5]), ((int) $mix[3]) / 100);
    }

    throw new UnexpectedValueException("Unreadable site colour [{$value}].");
}

/**
 * The colours inside a section of each tone the theme can draw, for one palette: its own
 * colours in the default tone, re-mapped by the tone blocks of resources/css/sites/_section.css
 * (and Tech's navy tech-night blocks), plus the small-text shades (--color-accent-ink,
 * --color-primary-ink) each theme stylesheet mixes from them.
 *
 * @param  array<string, string>  $colors
 * @return array<string, array<string, string>>
 */
function themesTestTones(Theme $theme, array $colors): array
{
    $sectionCss = (string) file_get_contents(resource_path('css/sites/_section.css'));
    $themeCss = (string) file_get_contents(base_path($theme->stylesheet()));
    $blocks = ['default' => ''];

    foreach (SectionTone::cases() as $tone) {
        if ($tone !== SectionTone::Default && preg_match("/\[data-tone='{$tone->value}'\] \{(.*?)\}/s", $sectionCss, $block) === 1) {
            $blocks[$tone->value] = $block[1];
        }
    }

    if (preg_match('/^\s*\.tech-night \{(.*?)\}/ms', $themeCss, $night) === 1) {
        $blocks['tech-night'] = $night[1];
    }

    preg_match('/--color-accent-ink:\s*([^;]+);/', $themeCss, $accentInk);
    preg_match('/--color-primary-ink:\s*([^;]+);/', $themeCss, $primaryInk);
    $tones = [];

    foreach ($blocks as $name => $block) {
        $tokens = $colors;
        preg_match_all('/--site-([a-z-]+):\s*([^;]+);/', (string) preg_replace('#/\*.*?\*/#s', '', $block), $declarations, PREG_SET_ORDER);

        foreach ($declarations as [, $token, $value]) {
            $tokens[$token] = preg_match('/^\d+%$/', trim($value)) === 1 ? trim($value) : themesTestCssColor(trim($value), $colors, $tokens);
        }

        $tokens['accent-ink'] = themesTestCssColor(trim($accentInk[1] ?? 'var(--site-ink)'), $colors, $tokens);
        $tokens['primary-ink'] = themesTestCssColor(trim($primaryInk[1] ?? 'var(--site-ink)'), $colors, $tokens);
        $tones[$name] = $tokens;
    }

    return $tones;
}

/**
 * Text (ink, muted, small accent text) on the page and on cards, button text, and focus rings
 * (the primary; the accent on Tech's navy; the contact fields' focus border). Small text
 * in the primary hue uses its own shade (--color-primary-ink, Q5); the primary itself is for large text and graphics.
 */
it('keeps text, button text and focus rings readable in every tone, theme and palette', function (Theme $theme): void {
    preg_match('/focus:border-([a-z-]+)/', (string) file_get_contents(resource_path("views/sites/themes/{$theme->key}/sections/contact/form.blade.php")), $fieldFocus);
    $failures = [];

    foreach ([null, ...array_keys($theme->palettes)] as $palette) {
        $colors = ($palette === null ? $theme : $theme->withOverrides(['palette' => $palette]))->colors;

        foreach (themesTestTones($theme, $colors) as $tone => $tokens) {
            $pairs = [
                ['ink', 'bg', Contrast::AA_TEXT], ['ink', 'surface', Contrast::AA_TEXT],
                ['muted', 'bg', Contrast::AA_TEXT], ['muted', 'surface', Contrast::AA_TEXT],
                ['accent-ink', 'bg', Contrast::AA_TEXT], ['accent-ink', 'surface', Contrast::AA_TEXT],
                ['primary-ink', 'bg', Contrast::AA_TEXT], ['primary-ink', 'surface', Contrast::AA_TEXT],
                ['on-primary', 'primary', Contrast::AA_TEXT],
                ...($tone === 'tech-night' ? [
                    ['accent', 'bg', Contrast::AA_GRAPHICS], ['accent', 'surface', Contrast::AA_GRAPHICS],
                ] : [
                    ['primary', 'bg', Contrast::AA_GRAPHICS], ['primary', 'surface', Contrast::AA_GRAPHICS],
                    [$fieldFocus[1] ?? 'primary', 'bg', Contrast::AA_GRAPHICS], [$fieldFocus[1] ?? 'primary', 'surface', Contrast::AA_GRAPHICS],
                ]),
            ];

            foreach ($pairs as [$foreground, $background, $minimum]) {
                $ratio = Contrast::ratio($tokens[$foreground], $tokens[$background]);

                if ($ratio < $minimum) {
                    $failures[] = sprintf('%s.%s %s: %s on %s is %.2f', $theme->key, $palette ?? 'default', $tone, $foreground, $background, $ratio);
                }
            }
        }
    }

    expect($fieldFocus)->not->toBeEmpty()
        ->and($failures)->toBe([]);
})->with(fn (): array => Themes::all());

it('mixes colours in OKLab the way the browser does', function (): void {
    expect(themesTestMix('#ffffff', '#000000', 1.0))->toBe('#ffffff')
        ->and(themesTestMix('#ffffff', '#000000', 0.0))->toBe('#000000')
        ->and(themesTestMix('#0f766e', '#0f766e', 0.4))->toBe('#0f766e')
        ->and(themesTestMix('#ffffff', '#000000', 0.5))->toBe('#636363');
});

it('gives every theme an accent shade for small text, leaning toward the text colour of each tone', function (Theme $theme): void {
    expect((string) file_get_contents(base_path($theme->stylesheet())))
        ->toContain('--color-accent-ink: color-mix(in oklab, var(--site-accent) var(--site-accent-ink-share, 65%), var(--site-ink));');
})->with(fn (): array => Themes::all());

it('prints site text in the full colour of a token, since only full colours are promised AA in every tone', function (): void {
    $translucent = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/sites'), FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        $contents = (string) file_get_contents($file->getPathname());

        if (preg_match_all('/(?<![\w:\/-])text-(?:ink|muted|on-primary|primary|accent(?:-ink)?)\/\d+|<p\b[^>]*\sclass="[^"]*(?<![\w:-])opacity-\d+/', $contents, $matches) > 0) {
            $translucent[Str::after($file->getPathname(), resource_path('views').DIRECTORY_SEPARATOR)] = $matches[0];
        }
    }

    expect($translucent)->toBe([]);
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

it('never puts button text on a gradient toward the accent, whose contrast with it is not promised', function (): void {
    $gradients = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views/sites'), FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if (preg_match_all('/to-accent[^"\']*\bfont-semibold text-on-primary/', (string) file_get_contents($file->getPathname()), $matches) > 0) {
            $gradients[$file->getFilename()] = $matches[0];
        }
    }

    expect($gradients)->toBe([]);
});
