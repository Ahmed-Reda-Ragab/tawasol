<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * What the public form endpoint found in a form's signed token (P1-11, FormTokens::check).
 */
enum FormTokenCheck: string
{
    /** Signed for this website and section, served long enough ago and recently enough. */
    case Valid = 'valid';

    /** Missing, malformed, or signed for another website or section. */
    case Invalid = 'invalid';

    /** Sent sooner after the page was served than a person can fill a form in. */
    case TooFast = 'too_fast';

    /** The page was served too long ago. */
    case Expired = 'expired';
}
