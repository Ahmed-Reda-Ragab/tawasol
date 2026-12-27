<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

final readonly class TextField extends Field
{
    public function __construct(string $key, string $label, bool $required = false, ?string $hint = null, public int $maxLength = 120)
    {
        parent::__construct($key, $label, $required, $hint);
    }

    public function type(): string
    {
        return 'text';
    }

    public function valueRules(): array
    {
        return ['string', 'max:'.$this->maxLength];
    }
}
