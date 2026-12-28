<?php

declare(strict_types=1);

namespace App\Modules\Crm\Enums;

/**
 * What a visitor did to contact the owner outside a form (P1-44).
 */
enum ContactIntentKind: string
{
    case WhatsappClick = 'whatsapp_click';
}
