<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * Plain multi-line text; line breaks are kept, HTML is shown as text.
 */
final readonly class TextareaField extends Field
{
    public function __construct(string $key, string $label, bool $required = false, ?string $hint = null, public int $maxLength = 1000, public int $rows = 4)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'textarea';
    }

    public function valueRules(): array
    {
        return ['string', 'max:'.$this->maxLength];
    }
}
