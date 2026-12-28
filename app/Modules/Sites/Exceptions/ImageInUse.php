<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * A library image cannot be deleted while sections of its website still show it.
 */
final class ImageInUse extends RuntimeException
{
    /**
     * @param  list<array{section_id: string, type: string}>  $usages  the sections that show the image
     */
    private function __construct(public readonly array $usages)
    {
        parent::__construct('The image is used by sections of its website.');
    }

    /**
     * @param  list<array{section_id: string, type: string}>  $usages
     */
    public static function in(array $usages): self
    {
        return new self($usages);
    }
}
