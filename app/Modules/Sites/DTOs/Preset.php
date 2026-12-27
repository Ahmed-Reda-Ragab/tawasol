<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;

/**
 * A starting configuration for a new website (plan §5.1): the suggested theme and
 * the home page sections in order. Its name, description and demo copy live in
 * lang/{locale}/presets.php under its key.
 */
final readonly class Preset
{
    /**
     * @param  list<string>  $sections  section type keys, top to bottom
     */
    public function __construct(
        public string $key,
        public string $template,
        public array $sections,
    ) {}

    public function name(?Locale $locale = null): string
    {
        return __("presets.{$this->key}.name", [], $locale?->value);
    }

    public function description(?Locale $locale = null): string
    {
        return __("presets.{$this->key}.description", [], $locale?->value);
    }

    /**
     * A new section's content in one language: the type's defaults with this preset's demo copy on top.
     *
     * @return array<string, mixed>
     */
    public function content(SectionType $type, Locale $locale): array
    {
        $demo = __("presets.{$this->key}.sections.{$type->key()}", [], $locale->value);

        return [...$type->defaults($locale, $this->key), ...(is_array($demo) ? $demo : [])];
    }
}
