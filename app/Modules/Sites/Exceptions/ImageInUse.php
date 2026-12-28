<?php

declare(strict_types=1);

namespace App\Modules\Sites\Exceptions;

use RuntimeException;

/**
 * A library image cannot be deleted while its website still shows it: in a section of
 * the draft, in its SEO settings, or in the version that is online (DeleteWebsiteImage).
 */
final class ImageInUse extends RuntimeException
{
    /**
     * @param  list<array{section_id: string|null, type: string, published?: bool}>  $usages  where the image shows
     */
    private function __construct(public readonly array $usages)
    {
        parent::__construct('The image is used by its website.');
    }

    /**
     * @param  list<array{section_id: string|null, type: string, published?: bool}>  $usages
     */
    public static function in(array $usages): self
    {
        return new self($usages);
    }

    /**
     * Whether only the published version still shows the image, so removing it from the
     * draft is not enough: the site must be updated too.
     */
    public function onlyPublished(): bool
    {
        foreach ($this->usages as $usage) {
            if (! ($usage['published'] ?? false)) {
                return false;
            }
        }

        return true;
    }
}
