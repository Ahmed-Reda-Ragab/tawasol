<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Theme;
use App\Modules\Sites\Themes\Themes;
use InvalidArgumentException;

/**
 * The themes defined in code (plan §5.2). An unknown key, such as a theme
 * that was removed, falls back to the default so a website always renders.
 */
final class ThemeRegistry
{
    /** @var array<string, Theme> */
    private array $themes = [];

    public function register(Theme $theme): void
    {
        if (isset($this->themes[$theme->key])) {
            throw new InvalidArgumentException("Theme [{$theme->key}] is already registered.");
        }

        $this->themes[$theme->key] = $theme;
    }

    public function find(string $key): ?Theme
    {
        return $this->themes[$key] ?? null;
    }

    public function findOrDefault(string $key): Theme
    {
        return $this->themes[$key] ?? $this->themes[Themes::DEFAULT] ?? throw new InvalidArgumentException('No default theme is registered.');
    }

    /**
     * @return array<string, Theme>
     */
    public function all(): array
    {
        return $this->themes;
    }
}
