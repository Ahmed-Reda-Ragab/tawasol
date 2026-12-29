<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * The look of a website's buttons (P2-08), chosen in the style panel and stored per theme
 * in websites.theme ({theme}.buttons). sites/page.blade.php prints it as data-buttons on
 * the body; resources/css/sites/_section.css restyles every .site-button (the main
 * buttons) and .site-button-secondary from it. Solid keeps the theme's own buttons, with
 * the corners of its radius token (--site-radius).
 */
enum ButtonStyle: string
{
    /** Filled with the main colour, with the theme's corners. */
    case Solid = 'solid';

    /** A border in the main colour on the background, filled on hover. */
    case Outline = 'outline';

    /** Filled, with fully rounded ends. */
    case Pill = 'pill';

    public function label(): string
    {
        return __('style.buttons.'.$this->value);
    }
}
