<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

final readonly class ToggleField extends Field
{
    public function translatable(): bool
    {
        return false;
    }

    public function type(): string
    {
        return 'toggle';
    }

    public function valueRules(): array
    {
        return ['boolean'];
    }

    public function sanitize(mixed $value): mixed
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
