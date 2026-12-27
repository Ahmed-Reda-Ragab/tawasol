<?php

declare(strict_types=1);

namespace App\Support\Forms;

/**
 * Translates an HTML field name into the keys Laravel uses for it.
 *
 * "profile[name][en]" → error/old-input key "profile.name.en", element id "profile-name-en".
 */
final readonly class FieldName
{
    public function __construct(public string $name) {}

    /**
     * The dot-notation key used by $errors and old().
     */
    public function key(): string
    {
        return trim(str_replace(['[]', '[', ']'], ['', '.', ''], $this->name), '.');
    }

    /**
     * A valid, readable element id.
     */
    public function id(): string
    {
        return trim((string) preg_replace('/[^A-Za-z0-9_-]+/', '-', $this->key()), '-');
    }
}
