<?php

declare(strict_types=1);

namespace App\Support\Localization;

/**
 * A model with translated attributes (ADR-008).
 *
 * Implemented by adding Spatie's HasTranslations trait, which provides the method:
 *
 *     class Service extends Model implements TranslatedContent
 *     {
 *         use HasTranslations;
 *     }
 */
interface TranslatedContent
{
    public function hasTranslation(string $key, ?string $locale = null): bool;
}
