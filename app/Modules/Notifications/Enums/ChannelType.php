<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Enums;

/**
 * How an alert reaches the owner (plan §8.1). Email is always there; Telegram
 * is connected by the owner (P1-16).
 */
enum ChannelType: string
{
    case Mail = 'mail';
    case Telegram = 'telegram';

    public function label(): string
    {
        return __('notifications.channels.'.$this->value);
    }
}
