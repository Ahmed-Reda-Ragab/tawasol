<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * Where one delivery stands (plan §8.6): pending until it is sent, failed once
 * every try failed, skipped when there was nothing left to send (the channel
 * was turned off or the lead deleted meanwhile, or the channel has no driver yet).
 */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';
    case Skipped = 'skipped';
}
