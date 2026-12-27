<?php

declare(strict_types=1);

namespace App\Modules\Sites\Presets;

use App\Modules\Sites\DTOs\Preset;

/**
 * The presets offered when creating a website. Phase 1 has the Freelancer preset;
 * Consultant, Portfolio, CV and Custom arrive in Phase 2 (plan §5.1).
 */
final class Presets
{
    public const string FREELANCER = 'freelancer';

    /**
     * @return list<Preset>
     */
    public static function all(): array
    {
        return [
            new Preset(self::FREELANCER, 'minimal', ['hero', 'about', 'services', 'contact', 'social']),
        ];
    }
}
