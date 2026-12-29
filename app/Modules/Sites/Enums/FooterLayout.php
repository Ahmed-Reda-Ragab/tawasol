<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * How a theme layout closes the page (P2-08), chosen in the style panel and stored per
 * theme in websites.theme ({theme}.footer).
 */
enum FooterLayout: string
{
    /** One band: the social section when the page has one, else the copyright line. */
    case Simple = 'simple';

    /** Columns with the name and a line from the profile, quick links, contact details and social links. */
    case Columns = 'columns';

    public function label(): string
    {
        return __('style.footer.'.$this->value);
    }
}
