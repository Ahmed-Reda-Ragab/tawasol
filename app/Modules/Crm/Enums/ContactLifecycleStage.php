<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * Whether a contact has bought yet (plan §6.1): a won lead makes its contact a customer.
 */
enum ContactLifecycleStage: string
{
    case Lead = 'lead';
    case Customer = 'customer';

    public function label(): string
    {
        return __('crm.lifecycle.'.$this->value);
    }
}
