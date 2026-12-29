<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use Closure;
use Illuminate\Support\Str;

/**
 * Where a button or link goes, shared by every language. A button is a
 * translated TextField for its label plus a UrlField.
 *
 * Only http(s) URLs, mailto:, tel: and #anchors on the same page are allowed,
 * so javascript:, data: and every other scheme are refused.
 */
final readonly class UrlField extends Field
{
    public const int MAX_LENGTH = 2048;

    public function type(): string
    {
        return 'url';
    }

    public function translatable(): bool
    {
        return false;
    }

    public function valueRules(): array
    {
        return [
            'string',
            'max:'.self::MAX_LENGTH,
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && ! self::isAllowed($value)) {
                    $fail('validation.url')->translate();
                }
            },
        ];
    }

    /**
     * Whether the URL, ignoring surrounding spaces, has an allowed form.
     */
    public static function isAllowed(string $url): bool
    {
        $url = trim($url);

        return preg_match('/^#[A-Za-z0-9_-]+$/D', $url) === 1
            || preg_match('/^mailto:[^\s@]+@[^\s@]+$/iD', $url) === 1
            || (preg_match('/^tel:\+?[0-9 ().-]+$/iD', $url) === 1 && preg_match('/[0-9]/', $url) === 1)
            || Str::isUrl($url, ['http', 'https']);
    }

    /**
     * Trims the URL; an empty one becomes null.
     */
    public function sanitize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $url = trim($value);

        return $url === '' ? null : $url;
    }
}
