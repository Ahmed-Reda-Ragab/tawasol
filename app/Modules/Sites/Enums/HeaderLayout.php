<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * How a theme layout arranges its header (P2-08), chosen in the style panel and stored
 * per theme in websites.theme ({theme}.header). Every layout draws all three in its own look.
 */
enum HeaderLayout: string
{
    /** The name at the inline start, the menu and the main button at the end. */
    case Start = 'start';

    /** The name centred, with the menu centred below it. */
    case Centered = 'centered';

    /** The name and a menu button only; the menu opens from the button on every screen. */
    case Minimal = 'minimal';

    public function label(): string
    {
        return __('style.header.'.$this->value);
    }
}
