<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

use Stevebauman\Purify\Facades\Purify;

/**
 * Formatted text, limited to the purify allowlist (ADR-008). Cleaned when saved
 * and again when rendered.
 */
final readonly class RichTextField extends Field
{
    public function __construct(string $key, string $label, bool $required = false, ?string $hint = null, public int $maxLength = 5000)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'rich_text';
    }

    public function valueRules(): array
    {
        return ['string', 'max:'.$this->maxLength];
    }

    public function sanitize(mixed $value): mixed
    {
        return is_string($value) ? Purify::clean($value) : $value;
    }
}
