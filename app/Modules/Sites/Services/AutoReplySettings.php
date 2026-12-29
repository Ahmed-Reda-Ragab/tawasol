<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Enums\Locale;
use App\Modules\Sites\Models\Website;

/**
 * A website's auto-reply (P3-09), kept in websites.settings.auto_reply: whether it is
 * on, and its text per language. A language without its own text uses the default
 * text in that language. Read from the website itself, never from a published
 * version, so a change takes effect at once.
 */
final readonly class AutoReplySettings
{
    public const string SETTING = 'auto_reply';

    public const int TEXT_MAX_LENGTH = 1000;

    /**
     * @param  array<string, string>  $texts  language code => the owner's text
     */
    public function __construct(
        public bool $enabled,
        public array $texts,
    ) {}

    public static function of(Website $website): self
    {
        $stored = $website->settings[self::SETTING] ?? null;
        $stored = is_array($stored) ? $stored : [];
        $texts = is_array($stored['text'] ?? null) ? $stored['text'] : [];

        return new self(
            enabled: ($stored['enabled'] ?? false) === true,
            texts: array_filter(
                array_map(static fn (mixed $text): string => is_string($text) ? trim($text) : '', $texts),
                static fn (string $text, int|string $code): bool => $text !== '' && is_string($code),
                ARRAY_FILTER_USE_BOTH,
            ),
        );
    }

    /**
     * The text sent in the language: the owner's, else the default.
     */
    public function textFor(Locale $locale): string
    {
        return $this->texts[$locale->value] ?? self::defaultText($locale);
    }

    public static function defaultText(Locale $locale): string
    {
        return __('websites.auto_reply.default_text', [], $locale->value);
    }
}
