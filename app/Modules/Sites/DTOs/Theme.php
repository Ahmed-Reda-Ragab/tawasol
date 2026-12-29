<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Sites\Enums\ButtonStyle;
use App\Modules\Sites\Enums\FooterLayout;
use App\Modules\Sites\Enums\HeaderLayout;
use App\Support\Color\Contrast;
use InvalidArgumentException;

/**
 * A website theme (plan §5.2, §5.6): a layout and the section views it restyles under
 * resources/views/sites/themes/{key}, one CSS bundle, and the design tokens
 * printed as CSS variables. Its name and description live in lang/{locale}/themes.php.
 *
 * The owner's style (P1-08) changes the tokens within what the theme offers: one of its
 * curated palettes or custom primary and accent colours, one of its font pairs, and a
 * corner style. Theme v1 (P2-08) adds the page chrome every layout honours: the header
 * arrangement, whether the header sticks, the footer and the button style. Each theme
 * declares its own defaults for them. See withOverrides().
 *
 * A premium theme (P4-04) can be chosen only on a plan with templates.premium; a website
 * already on it keeps rendering it whatever the plan (PremiumThemes).
 */
final readonly class Theme
{
    public const array COLOR_TOKENS = ['primary', 'on-primary', 'accent', 'bg', 'surface', 'ink', 'muted', 'line'];

    /**
     * The corner styles the style panel offers. Each theme maps them to its own radius.
     */
    public const array RADII = ['sharp', 'soft', 'round'];

    /**
     * The radii of a theme that declares none.
     *
     * @var array<string, string>
     */
    public const array DEFAULT_RADII = ['sharp' => '0.25rem', 'soft' => '0.75rem', 'round' => '1.5rem'];

    /**
     * The text colours tried on a custom primary, white first: the one with the better contrast wins.
     */
    public const array ON_PRIMARY_CANDIDATES = ['#ffffff', '#111111'];

    /**
     * The parts of the style an owner may override, as stored in websites.theme.
     */
    public const array OVERRIDES = ['palette', 'colors', 'font_pair', 'radius', 'header', 'sticky_header', 'footer', 'buttons'];

    /**
     * Slugs the style panel uses for its own choices, so no palette or font pair may take them.
     */
    private const array RESERVED_SLUGS = ['default', 'custom'];

    /** @var array<string, string> the rem value of each RADII name */
    public array $radii;

    /**
     * @param  array<string, string>  $colors  hex colours keyed by COLOR_TOKENS
     * @param  array<string, string>  $fonts  font aliases from vite.config.js, keyed heading and body
     * @param  array<string, array<string, string>>  $palettes  curated alternatives to $colors, each a full
     *                                                          COLOR_TOKENS set, keyed by a slug named in
     *                                                          lang/{locale}/themes.php ({key}.palettes.{slug})
     * @param  array<string, array<string, string>>  $fontPairs  the font pairs the owner may pick, keyed by slug,
     *                                                           each with heading and body aliases
     * @param  array<string, string>  $radii  the rem value of each RADII name; empty for DEFAULT_RADII
     * @param  HeaderLayout  $header  how the layout arranges its header
     * @param  bool  $stickyHeader  whether the header stays at the top while the page scrolls
     * @param  FooterLayout  $footer  how the layout closes the page
     * @param  ButtonStyle  $buttons  the look of the page's buttons
     * @param  bool  $premium  only plans with templates.premium may choose it
     */
    public function __construct(
        public string $key,
        public array $colors,
        public array $fonts,
        public string $radius,
        public array $palettes = [],
        public array $fontPairs = [],
        array $radii = [],
        public HeaderLayout $header = HeaderLayout::Start,
        public bool $stickyHeader = true,
        public FooterLayout $footer = FooterLayout::Simple,
        public ButtonStyle $buttons = ButtonStyle::Solid,
        public bool $premium = false,
    ) {
        if (preg_match('/^[a-z0-9-]+$/D', $key) !== 1) {
            throw new InvalidArgumentException("Theme key [{$key}] may only use lowercase letters, digits and dashes.");
        }

        self::assertColors($colors, "Theme [{$key}]");
        self::assertFonts($fonts, "Theme [{$key}]");
        self::assertRadius($radius, "Theme [{$key}]");

        foreach ($palettes as $slug => $palette) {
            self::assertSlug((string) $slug, "Theme [{$key}] palette");
            self::assertColors($palette, "Theme [{$key}] palette [{$slug}]");
        }

        foreach ($fontPairs as $slug => $pair) {
            self::assertSlug((string) $slug, "Theme [{$key}] font pair");
            self::assertFonts($pair, "Theme [{$key}] font pair [{$slug}]");
        }

        $radii = $radii === [] ? self::DEFAULT_RADII : $radii;
        $names = array_keys($radii);
        sort($names);
        $expected = self::RADII;
        sort($expected);

        if ($names !== $expected) {
            throw new InvalidArgumentException("Theme [{$key}] needs a radius for each of [".implode(', ', self::RADII).'].');
        }

        foreach ($radii as $name => $value) {
            self::assertRadius($value, "Theme [{$key}] radius [{$name}]");
        }

        $this->radii = $radii;
    }

    public function name(?Locale $locale = null): string
    {
        return __("themes.{$this->key}.name", [], $locale?->value);
    }

    public function description(?Locale $locale = null): string
    {
        return __("themes.{$this->key}.description", [], $locale?->value);
    }

    public function paletteName(string $slug, ?Locale $locale = null): string
    {
        return __("themes.{$this->key}.palettes.{$slug}", [], $locale?->value);
    }

    public function stylesheet(): string
    {
        return "resources/css/sites/{$this->key}.css";
    }

    /**
     * @return list<string>
     */
    public function fontAliases(): array
    {
        return array_values(array_unique([$this->fonts['heading'], $this->fonts['body']]));
    }

    /**
     * The RADII name of this theme's radius, or null when it matches none.
     */
    public function radiusName(): ?string
    {
        $name = array_search($this->radius, $this->radii, true);

        return is_string($name) ? $name : null;
    }

    /**
     * The contrast of on-primary text on the primary colour (buttons, the brand tone).
     */
    public function onPrimaryContrast(): float
    {
        return Contrast::ratio($this->colors['on-primary'], $this->colors['primary']);
    }

    /**
     * The contrast of the accent on the page background.
     */
    public function accentContrast(): float
    {
        return Contrast::ratio($this->colors['accent'], $this->colors['bg']);
    }

    /**
     * The contrast of the text colour on the page background.
     */
    public function inkContrast(): float
    {
        return Contrast::ratio($this->colors['ink'], $this->colors['bg']);
    }

    /**
     * This theme in the owner's style (P1-08). Each override must be something the theme offers,
     * and the result goes through the constructor again, so nothing unchecked is ever printed into CSS.
     *
     * - palette: the slug of one of $palettes, or
     * - colors: a custom primary and accent (#rrggbb both) on this theme's other colours; on-primary
     *   becomes white or near-black, whichever reads better on the primary;
     * - font_pair: the slug of one of $fontPairs;
     * - radius: sharp, soft or round, mapped to this theme's $radii;
     * - header: start, centered or minimal (HeaderLayout);
     * - sticky_header: true or false, nothing else;
     * - footer: simple or columns (FooterLayout);
     * - buttons: solid, outline or pill (ButtonStyle).
     *
     * Contrast is not checked here: the style panel refuses low contrast (UpdateWebsiteStyleRequest).
     *
     * @param  array<string, mixed>  $overrides  {palette?: string, colors?: array{primary: string, accent: string}, font_pair?: string, radius?: string, header?: string, sticky_header?: bool, footer?: string, buttons?: string}
     *
     * @throws InvalidArgumentException when an override is unknown or invalid
     */
    public function withOverrides(array $overrides): self
    {
        $unknown = array_diff(array_map(strval(...), array_keys($overrides)), self::OVERRIDES);

        if ($unknown !== []) {
            throw new InvalidArgumentException("Theme [{$this->key}] has no style option [".implode(', ', $unknown).'].');
        }

        if (array_key_exists('palette', $overrides) && array_key_exists('colors', $overrides)) {
            throw new InvalidArgumentException("Theme [{$this->key}] takes a palette or custom colours, not both.");
        }

        $colors = $this->colors;

        if (array_key_exists('palette', $overrides)) {
            $colors = $this->palettes[self::slugIn($overrides['palette'], $this->palettes, "Theme [{$this->key}] has no palette")];
        }

        if (array_key_exists('colors', $overrides)) {
            $colors = [...$colors, ...$this->customColors($overrides['colors'])];
        }

        $fonts = $this->fonts;

        if (array_key_exists('font_pair', $overrides)) {
            $fonts = $this->fontPairs[self::slugIn($overrides['font_pair'], $this->fontPairs, "Theme [{$this->key}] has no font pair")];
        }

        $radius = $this->radius;

        if (array_key_exists('radius', $overrides)) {
            $radius = $this->radii[self::slugIn($overrides['radius'], $this->radii, "Theme [{$this->key}] has no radius")];
        }

        if (array_key_exists('sticky_header', $overrides) && ! is_bool($overrides['sticky_header'])) {
            throw new InvalidArgumentException("Theme [{$this->key}] takes the sticky header as true or false.");
        }

        return new self(
            $this->key,
            $colors,
            $fonts,
            $radius,
            $this->palettes,
            $this->fontPairs,
            $this->radii,
            array_key_exists('header', $overrides) ? self::caseOf(HeaderLayout::class, $overrides['header'], "Theme [{$this->key}] has no header layout") : $this->header,
            array_key_exists('sticky_header', $overrides) ? $overrides['sticky_header'] : $this->stickyHeader,
            array_key_exists('footer', $overrides) ? self::caseOf(FooterLayout::class, $overrides['footer'], "Theme [{$this->key}] has no footer layout") : $this->footer,
            array_key_exists('buttons', $overrides) ? self::caseOf(ButtonStyle::class, $overrides['buttons'], "Theme [{$this->key}] has no button style") : $this->buttons,
            $this->premium,
        );
    }

    /**
     * This theme, offered only to plans with templates.premium (or not).
     */
    public function withPremium(bool $premium = true): self
    {
        return new self(
            $this->key,
            $this->colors,
            $this->fonts,
            $this->radius,
            $this->palettes,
            $this->fontPairs,
            $this->radii,
            $this->header,
            $this->stickyHeader,
            $this->footer,
            $this->buttons,
            $premium,
        );
    }

    /**
     * The page chrome as the style panel names it: header, sticky_header, footer and buttons.
     *
     * @return array{header: string, sticky_header: bool, footer: string, buttons: string}
     */
    public function chrome(): array
    {
        return [
            'header' => $this->header->value,
            'sticky_header' => $this->stickyHeader,
            'footer' => $this->footer->value,
            'buttons' => $this->buttons->value,
        ];
    }

    /**
     * The :root block for this theme. Every value was validated in the constructor,
     * so nothing unchecked is ever printed into CSS.
     *
     * Each colour is printed twice: --site-{token}, which section tones re-map, and
     * --site-base-{token}, the untouched value the tones derive from (resources/css/sites/_section.css).
     */
    public function cssVariables(): string
    {
        $declarations = [];

        foreach (self::COLOR_TOKENS as $token) {
            $declarations[] = "--site-{$token}: {$this->colors[$token]}";
        }

        foreach (self::COLOR_TOKENS as $token) {
            $declarations[] = "--site-base-{$token}: {$this->colors[$token]}";
        }

        foreach (['heading', 'body'] as $role) {
            $declarations[] = "--site-font-{$role}: var(--font-{$this->fonts[$role]}), ui-sans-serif, system-ui, sans-serif";
        }

        $declarations[] = "--site-radius: {$this->radius}";

        return ':root{'.implode(';', $declarations).'}';
    }

    /**
     * @return array{primary: string, accent: string, on-primary: string}
     */
    private function customColors(mixed $custom): array
    {
        if (! is_array($custom) || ! self::hasExactKeys($custom, ['primary', 'accent'])) {
            throw new InvalidArgumentException("Theme [{$this->key}] needs custom colours as exactly a primary and an accent.");
        }

        foreach ($custom as $token => $value) {
            if (! is_string($value) || preg_match('/^#[0-9a-f]{6}$/iD', $value) !== 1) {
                throw new InvalidArgumentException("Theme [{$this->key}] needs a hex colour for the custom [{$token}].");
            }
        }

        $primary = strtolower($custom['primary']);

        return [
            'primary' => $primary,
            'accent' => strtolower($custom['accent']),
            'on-primary' => Contrast::bestOn($primary, self::ON_PRIMARY_CANDIDATES),
        ];
    }

    /**
     * The case of a string-backed enum with this value.
     *
     * @template TEnum of HeaderLayout|FooterLayout|ButtonStyle
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum
     */
    private static function caseOf(string $enum, mixed $value, string $message): HeaderLayout|FooterLayout|ButtonStyle
    {
        $case = is_string($value) ? $enum::tryFrom($value) : null;

        if ($case === null) {
            throw new InvalidArgumentException($message.' ['.(is_scalar($value) ? $value : get_debug_type($value)).'].');
        }

        return $case;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private static function slugIn(mixed $slug, array $options, string $message): string
    {
        if (! is_string($slug) || ! array_key_exists($slug, $options)) {
            throw new InvalidArgumentException($message.' ['.(is_scalar($slug) ? $slug : get_debug_type($slug)).'].');
        }

        return $slug;
    }

    /**
     * @param  array<mixed>  $values
     * @param  list<string>  $keys
     */
    private static function hasExactKeys(array $values, array $keys): bool
    {
        $actual = array_map(strval(...), array_keys($values));
        sort($actual);
        sort($keys);

        return $actual === $keys;
    }

    /**
     * @param  array<mixed>  $colors
     */
    private static function assertColors(array $colors, string $owner): void
    {
        foreach (self::COLOR_TOKENS as $token) {
            if (! is_string($colors[$token] ?? null) || preg_match('/^#[0-9a-f]{6}$/iD', $colors[$token]) !== 1) {
                throw new InvalidArgumentException("{$owner} needs a hex colour for [{$token}].");
            }
        }
    }

    /**
     * @param  array<mixed>  $fonts
     */
    private static function assertFonts(array $fonts, string $owner): void
    {
        foreach (['heading', 'body'] as $role) {
            if (! is_string($fonts[$role] ?? null) || preg_match('/^[a-z0-9-]+$/D', $fonts[$role]) !== 1) {
                throw new InvalidArgumentException("{$owner} needs a font alias for [{$role}].");
            }
        }
    }

    private static function assertRadius(string $radius, string $owner): void
    {
        if (preg_match('/^\d+(\.\d+)?rem$/D', $radius) !== 1) {
            throw new InvalidArgumentException("{$owner} has an invalid radius [{$radius}].");
        }
    }

    private static function assertSlug(string $slug, string $owner): void
    {
        if (preg_match('/^[a-z0-9-]+$/D', $slug) !== 1 || in_array($slug, self::RESERVED_SLUGS, true)) {
            throw new InvalidArgumentException("{$owner} [{$slug}] needs a slug of lowercase letters, digits and dashes, other than default and custom.");
        }
    }
}
