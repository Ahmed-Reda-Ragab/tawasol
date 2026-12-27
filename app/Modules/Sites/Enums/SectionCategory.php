<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * Where a section's data comes from (plan §5.3).
 */
enum SectionCategory: string
{
    /** Text and media stored on the section itself. */
    case Content = 'content';

    /** The professional profile, live. */
    case ProfileBound = 'profile_bound';

    /** The services catalog, live. */
    case CatalogBound = 'catalog_bound';

    /** Writes into CRM intake. */
    case Form = 'form';
}
