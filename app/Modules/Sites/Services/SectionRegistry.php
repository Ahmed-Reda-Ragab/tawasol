<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\SectionType;
use InvalidArgumentException;

/**
 * Every section type the builder knows, by key (plan §5.7). Unknown keys return
 * null so stored sections of a removed type are skipped, never rendered raw.
 */
final class SectionRegistry
{
    /** @var array<string, SectionType> */
    private array $types = [];

    public function register(SectionType $type): void
    {
        if (isset($this->types[$type->key()])) {
            throw new InvalidArgumentException("Section type [{$type->key()}] is already registered.");
        }

        if ($type->variants() === []) {
            throw new InvalidArgumentException("Section type [{$type->key()}] needs at least one variant.");
        }

        $this->types[$type->key()] = $type;
    }

    public function find(string $key): ?SectionType
    {
        return $this->types[$key] ?? null;
    }

    /**
     * @return array<string, SectionType>
     */
    public function all(): array
    {
        return $this->types;
    }
}
