<?php

declare(strict_types=1);

namespace App\Modules\Profile\Models\Concerns;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared by the profile's list models: the owner's order (sort_order 1…n), and
 * translated text read without mixing languages. The model also uses HasTranslations.
 */
trait IsProfileItem
{
    /**
     * The text in this language only, trimmed, or null when it is not written in it.
     */
    public function textIn(string $attribute, string $locale): ?string
    {
        $text = trim((string) $this->getTranslationWithoutFallback($attribute, $locale));

        return $text === '' ? null : $text;
    }

    /**
     * The text in the given language (the dashboard's by default), else in the first
     * other language that has it, else an empty string.
     */
    public function textInAnyLanguage(string $attribute, ?string $preferred = null): string
    {
        $preferred ??= app()->getLocale();
        $languages = [$preferred, ...array_diff(array_map(static fn (Locale $locale): string => $locale->value, Locale::cases()), [$preferred])];

        foreach ($languages as $language) {
            $text = $this->textIn($attribute, $language);

            if ($text !== null) {
                return $text;
            }
        }

        return '';
    }

    /**
     * The position a new item takes: after every other one.
     */
    public static function nextSortOrder(): int
    {
        return (int) static::query()->max('sort_order') + 1;
    }

    /**
     * In the owner's order, oldest first among equals.
     *
     * @param  Builder<static>  $query
     */
    protected function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('created_at');
    }
}
