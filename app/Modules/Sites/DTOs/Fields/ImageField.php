<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs\Fields;

/**
 * An image chosen in the editor, stored as the uuid of a media item of the same
 * workspace. Uploading arrives with the editor (P1-07).
 */
final readonly class ImageField extends Field
{
    public function translatable(): bool
    {
        return false;
    }

    public function type(): string
    {
        return 'image';
    }

    public function valueRules(): array
    {
        return ['string', 'uuid'];
    }
}
