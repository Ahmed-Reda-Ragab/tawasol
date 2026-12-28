<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use InvalidArgumentException;

/**
 * A website theme (plan §5.2, §5.6): a layout and the section views it restyles under
 * resources/views/sites/themes/{key}, one CSS bundle, and the design tokens
 * printed as CSS variables. Its name and description live in lang/{locale}/themes.php.
 */
final readonly class Theme
{
    public const array COLOR_TOKENS = ['primary', 'on-primary', 'accent', 'bg', 'surface', 'ink', 'muted', 'line'];

    /**
     * @param  array<string, string>  $colors  hex colours keyed by COLOR_TOKENS
     * @param  array<string, string>  $fonts  font aliases from vite.config.js, keyed heading and body
     */
    public function __construct(
        public string $key,
        public array $colors,
        public array $fonts,
        public string $radius,
    ) {
        if (preg_match('/^[a-z0-9-]+$/', $key) !== 1) {
            throw new InvalidArgumentException("Theme key [{$key}] may only use lowercase letters, digits and dashes.");
        }

        foreach (self::COLOR_TOKENS as $token) {
            if (preg_match('/^#[0-9a-f]{6}$/i', $colors[$token] ?? '') !== 1) {
                throw new InvalidArgumentException("Theme [{$key}] needs a hex colour for [{$token}].");
            }
        }

        foreach (['heading', 'body'] as $role) {
            if (preg_match('/^[a-z0-9-]+$/', $fonts[$role] ?? '') !== 1) {
                throw new InvalidArgumentException("Theme [{$key}] needs a font alias for [{$role}].");
            }
        }

        if (preg_match('/^\d+(\.\d+)?rem$/', $radius) !== 1) {
            throw new InvalidArgumentException("Theme [{$key}] has an invalid radius [{$radius}].");
        }
    }

    public function name(?Locale $locale = null): string
    {
        return __("themes.{$this->key}.name", [], $locale?->value);
    }

    public function description(?Locale $locale = null): string
    {
        return __("themes.{$this->key}.description", [], $locale?->value);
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
}
