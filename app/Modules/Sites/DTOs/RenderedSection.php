<?php

declare(strict_types=1);

namespace App\Modules\Sites\DTOs;

use Illuminate\Support\HtmlString;

/**
 * One section drawn by its view, for a theme layout to arrange
 * (in order, or in tabs as the vCard theme does).
 *
 * The anchor is unique on the page (gallery, gallery-2…), so menus and tabs link
 * to it, never to the type. The site menu lists the sections with inMenu, under menuLabel.
 */
final readonly class RenderedSection
{
    public function __construct(
        public string $type,
        public string $anchor,
        public HtmlString $html,
        public bool $inMenu = false,
        public string $menuLabel = '',
    ) {}
}
