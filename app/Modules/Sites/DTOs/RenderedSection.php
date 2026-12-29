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
 *
 * sectionId and variant let a layout treat a section apart (the vCard theme keeps a floating
 * WhatsApp button out of its tabs). link is where the section leads outside the page, for the
 * header's main button: the wa.me link of a WhatsApp section (P1-45), else null.
 */
final readonly class RenderedSection
{
    public function __construct(
        public string $type,
        public string $anchor,
        public HtmlString $html,
        public bool $inMenu = false,
        public string $menuLabel = '',
        public string $sectionId = '',
        public string $variant = '',
        public ?string $link = null,
    ) {}

    /**
     * Whether the section floats over the page instead of taking a place in it.
     */
    public function floats(): bool
    {
        return $this->variant === 'floating';
    }
}
