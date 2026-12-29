<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What a block list entry matches (P3-08): a normalized email, or the hash of an IP address.
 */
enum SpamBlockType: string
{
    case Email = 'email';
    case Ip = 'ip';

    public function label(): string
    {
        return __('crm.spam.block_types.'.$this->value);
    }
}
