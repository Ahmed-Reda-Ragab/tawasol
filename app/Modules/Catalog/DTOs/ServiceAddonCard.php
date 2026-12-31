<?php

declare(strict_types=1);

namespace App\Modules\Catalog\DTOs;

/**
 * An add-on of a service in one language, with its price as visitors read it (S25).
 */
final readonly class ServiceAddonCard
{
    public function __construct(
        public string $id,
        public string $name,
        public string $price,
    ) {}
}
