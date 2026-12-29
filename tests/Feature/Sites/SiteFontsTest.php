<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Services\SiteFonts;
use App\Modules\Sites\Services\ThemeRegistry;
use App\Modules\Sites\Themes\Themes;
use Illuminate\Foundation\Vite;
use Illuminate\Support\HtmlString;

/*
 * A website page preloads only the font files of the scripts it draws (P2-15): every font ships
 * an Arabic and a Latin file per weight, and a preload downloads a file whether the page draws
 * it or not. English pages draw Latin only; Arabic pages draw both.
 */

/**
 * What @fonts prints for one font in two weights, as the Vite font manifest has it.
 */
function siteFontsManifestTags(): string
{
    return <<<'HTML'
        <link rel="preload" as="font" href="https://sara.test/build/assets/plex-400-latin.woff2" type="font/woff2" crossorigin="anonymous" />
        <link rel="preload" as="font" href="https://sara.test/build/assets/plex-400-arabic.woff2" type="font/woff2" crossorigin="anonymous" />
        <link rel="preload" as="font" href="https://sara.test/build/assets/plex-600-latin.woff2" type="font/woff2" crossorigin="anonymous" />
        <link rel="preload" as="font" href="https://sara.test/build/assets/plex-600-arabic.woff2" type="font/woff2" crossorigin="anonymous" />
        <style>
        @font-face {
          font-family: "IBM Plex Sans Arabic";
          font-weight: 400;
          font-display: swap;
          src: url("/build/assets/plex-400-latin.woff2") format("woff2"), url("/build/assets/plex-400-latin.woff") format("woff");
          unicode-range: U+0000-00FF,U+0131,U+2000-206F;
        }
        @font-face {
          font-family: "IBM Plex Sans Arabic";
          font-weight: 400;
          font-display: swap;
          src: url("/build/assets/plex-400-arabic.woff2") format("woff2"), url("/build/assets/plex-400-arabic.woff") format("woff");
          unicode-range: U+0600-06FF,U+0750-077F,U+FB50-FDFF;
        }
        @font-face {
          font-family: "IBM Plex Sans Arabic";
          font-weight: 600;
          font-display: swap;
          src: url("/build/assets/plex-600-latin.woff2") format("woff2");
          unicode-range: U+0000-00FF;
        }
        @font-face {
          font-family: "IBM Plex Sans Arabic";
          font-weight: 600;
          font-display: swap;
          src: url("/build/assets/plex-600-arabic.woff2") format("woff2");
          unicode-range: U+06??;
        }
        </style>
        HTML;
}

/**
 * The files a page's font tags preload.
 *
 * @return list<string>
 */
function siteFontsPreloads(string $html): array
{
    preg_match_all('/<link rel="preload" as="font" href="([^"]+)"/', $html, $links);

    return $links[1];
}

/**
 * The font tags of the theme in the language, from the real Vite font manifest. Vite prints a
 * preload once per request, so its memory of printed preloads is cleared first.
 */
function siteFontsRealTags(Theme $theme, Locale $locale): string
{
    app(Vite::class)->flush();

    return app(SiteFonts::class)->tags($theme, $locale)->toHtml();
}

it('preloads only the files of the scripts the page language draws and keeps every font rule', function (Locale $locale, array $preloaded): void {
    $this->mock(Vite::class)->shouldReceive('fonts')->once()->with(['ibm-plex-sans-arabic'])->andReturn(new HtmlString(siteFontsManifestTags()));

    $html = app(SiteFonts::class)->tags(app(ThemeRegistry::class)->findOrDefault('minimal'), $locale)->toHtml();

    expect(siteFontsPreloads($html))->toBe($preloaded)
        ->and(substr_count($html, '@font-face'))->toBe(4)
        ->and($html)->toContain('url("/build/assets/plex-400-latin.woff2")', 'url("/build/assets/plex-600-arabic.woff2")');
})->with([
    'Arabic, which shows Latin digits and emails too' => [Locale::Arabic, [
        'https://sara.test/build/assets/plex-400-latin.woff2', 'https://sara.test/build/assets/plex-400-arabic.woff2',
        'https://sara.test/build/assets/plex-600-latin.woff2', 'https://sara.test/build/assets/plex-600-arabic.woff2',
    ]],
    'English' => [Locale::English, ['https://sara.test/build/assets/plex-400-latin.woff2', 'https://sara.test/build/assets/plex-600-latin.woff2']],
]);

it('keeps a preload whose file no rule describes, as from the Vite dev server', function (): void {
    $this->mock(Vite::class)->shouldReceive('fonts')->andReturn(new HtmlString(
        '<link rel="preload" as="font" href="http://localhost:5173/@fonts/plex-400.woff2" type="font/woff2" crossorigin="anonymous" />'
        ."\n".'<style>@font-face { font-family: "IBM Plex Sans Arabic"; src: url("http://localhost:5173/@fonts/plex-400.woff2"); }</style>',
    ));

    expect(siteFontsPreloads(app(SiteFonts::class)->tags(app(ThemeRegistry::class)->findOrDefault('minimal'), Locale::English)->toHtml()))
        ->toBe(['http://localhost:5173/@fonts/plex-400.woff2']);
});

it('keeps every real font preload on Arabic pages and only the Latin half on English pages', function (Theme $theme): void {
    app(Vite::class)->flush();
    $all = siteFontsPreloads(app(Vite::class)->fonts($theme->fontAliases())->toHtml());
    $arabic = siteFontsPreloads(siteFontsRealTags($theme, Locale::Arabic));
    $english = siteFontsPreloads(siteFontsRealTags($theme, Locale::English));

    expect($arabic)->toBe($all)
        ->and($english)->not->toBeEmpty()
        ->and(count($english) * 2)->toBe(count($all))
        ->and(array_diff($english, $all))->toBe([]);
})->with(fn (): array => Themes::all());

it('prints the font tags of the page language on a website page', function (): void {
    $theme = app(ThemeRegistry::class)->findOrDefault('executive');
    $english = siteFontsPreloads(siteFontsRealTags($theme, Locale::English));

    app(Vite::class)->flush();
    $html = view('sites.page', [
        'theme' => $theme,
        'site' => new SiteContext(Locale::English, null),
        'websiteName' => 'Studio Sara',
        'sections' => [],
        'previewBar' => null,
    ])->render();

    expect(siteFontsPreloads($html))->not->toBeEmpty()->toBe($english);
});
