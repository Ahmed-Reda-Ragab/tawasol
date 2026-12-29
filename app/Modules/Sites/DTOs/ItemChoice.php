<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

/**
 * One item the owner can pick for a section (ChoosesItems): its id, its name and an
 * optional detail (the organization and dates of a job, a skill's group…).
 */
final readonly class ItemChoice
{
    public function __construct(
        public string $id,
        public string $label,
        public ?string $detail = null,
    ) {}
}
