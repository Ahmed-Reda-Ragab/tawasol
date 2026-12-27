<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\DTOs\Preset;
use InvalidArgumentException;

/**
 * The presets a new website can start from, defined in code (plan §5.1).
 */
final class PresetRegistry
{
    /** @var array<string, Preset> */
    private array $presets = [];

    public function __construct(private readonly SectionRegistry $sections) {}

    public function register(Preset $preset): void
    {
        if (isset($this->presets[$preset->key])) {
            throw new InvalidArgumentException("Preset [{$preset->key}] is already registered.");
        }

        foreach ($preset->sections as $type) {
            if ($this->sections->find($type) === null) {
                throw new InvalidArgumentException("Preset [{$preset->key}] uses the unknown section type [{$type}].");
            }
        }

        $this->presets[$preset->key] = $preset;
    }

    public function find(string $key): ?Preset
    {
        return $this->presets[$key] ?? null;
    }

    /**
     * @return array<string, Preset>
     */
    public function all(): array
    {
        return $this->presets;
    }
}
