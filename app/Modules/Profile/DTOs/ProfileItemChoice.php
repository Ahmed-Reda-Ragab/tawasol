<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * An item of a profile list as a choice in an editor: its id, its name and a short
 * second line (where, when), or null.
 */
final readonly class ProfileItemChoice
{
    public function __construct(
        public string $id,
        public string $label,
        public ?string $detail,
    ) {}
}
