<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * A change to a website's sections that the editor can undo (P2-01, SectionHistory).
 */
enum SectionChange: string
{
    /** The content or look of a section was saved. */
    case Updated = 'updated';

    /** A section was hidden or shown. */
    case Visibility = 'visibility';

    /** A section moved one place up or down. */
    case Moved = 'moved';

    /** A section was added. */
    case Added = 'added';

    /** A section was copied. */
    case Duplicated = 'duplicated';

    /** A section was deleted. */
    case Removed = 'removed';
}
