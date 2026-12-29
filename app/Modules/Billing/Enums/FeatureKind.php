<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * A plan feature is a flag (on or off) or a limit (a count, null for unlimited), as the
 * features and limits of config/plans.php.
 */
enum FeatureKind: string
{
    case Flag = 'flag';
    case Limit = 'limit';
}
