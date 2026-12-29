<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * How the public form endpoint answered a visitor (P1-11, FormOutcome).
 */
enum FormOutcomeStatus: string
{
    /** Accepted: the visitor sees the thank-you message (also for spam, which is kept quietly). */
    case Sent = 'sent';

    /** Not accepted: the visitor sees what to fix, or why to send again. */
    case Invalid = 'invalid';

    /** Accepted, but storing it failed: the visitor is asked to try again. */
    case Failed = 'failed';
}
