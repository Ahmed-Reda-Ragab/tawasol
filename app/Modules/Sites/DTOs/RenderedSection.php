<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use Illuminate\Support\HtmlString;

/**
 * One section drawn by its theme view, for a theme layout to arrange
 * (in order, or in tabs as the vCard theme does).
 */
final readonly class RenderedSection
{
    public function __construct(
        public string $type,
        public string $anchor,
        public HtmlString $html,
    ) {}
}
