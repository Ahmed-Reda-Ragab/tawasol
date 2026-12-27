<?php

declare(strict_types=1);

namespace App\Modules\Sites\Enums;

/**
 * draft → published ⇄ unpublished; suspended is set by platform staff only (plan §4.2).
 */
enum WebsiteStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Suspended = 'suspended';

    public function label(): string
    {
        return __('websites.status.'.$this->value);
    }

    /**
     * Badge color in the dashboard.
     */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'stone',
            self::Published => 'green',
            self::Unpublished => 'amber',
            self::Suspended => 'red',
        };
    }
}
