<?php

declare(strict_types=1);

namespace App\Modules\Directory\Services;

use App\Enums\Locale;

/**
 * The directory's fixed lists (config/directory.php) with their names (lang directory.php).
 */
final class DirectoryCatalog
{
    /**
     * @return list<string>
     */
    public function categoryKeys(): array
    {
        return array_values((array) config('directory.categories', []));
    }

    /**
     * @return list<string>
     */
    public function governorateKeys(): array
    {
        return array_values((array) config('directory.governorates', []));
    }

    /**
     * @return array<string, string>
     */
    public function categories(): array
    {
        return $this->named('categories', $this->categoryKeys());
    }

    /**
     * @return array<string, string>
     */
    public function governorates(): array
    {
        return $this->named('governorates', $this->governorateKeys());
    }

    public function category(string $key, ?Locale $locale = null): string
    {
        return __('directory.categories.'.$key, [], $locale?->value);
    }

    public function governorate(string $key, ?Locale $locale = null): string
    {
        return __('directory.governorates.'.$key, [], $locale?->value);
    }

    public function suggestedFor(string $presetKey): ?string
    {
        $key = config('directory.preset_categories.'.$presetKey);

        return is_string($key) ? $key : null;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private function named(string $list, array $keys): array
    {
        $names = [];

        foreach ($keys as $key) {
            $names[$key] = __("directory.{$list}.{$key}");
        }

        return $names;
    }
}
