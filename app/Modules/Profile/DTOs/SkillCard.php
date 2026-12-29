<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

/**
 * One skill in one language, as website sections show it: a level from 1 to $maxLevel,
 * or null for none, and a group name, or null.
 */
final readonly class SkillCard
{
    public function __construct(
        public string $id,
        public string $name,
        public ?int $level,
        public ?string $group,
        public int $maxLevel = 5,
    ) {}
}
