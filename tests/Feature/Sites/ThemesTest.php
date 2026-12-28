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

it('gives every theme an accent shade for small text, leaning toward the text colour of each tone', function (Theme $theme): void {
    expect((string) file_get_contents(base_path($theme->stylesheet())))
        ->toContain('--color-accent-ink: color-mix(in oklab, var(--site-accent) 65%, var(--site-ink));');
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
