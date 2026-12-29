<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A verified webhook from a payment gateway, stored once per (gateway, gateway_event_id)
 * and applied once (processed_at).
 *
 * @property int $id
 * @property string $gateway
 * @property string $gateway_event_id
 * @property string $type
 * @property array<string, mixed> $payload
 * @property Carbon|null $processed_at
 * @property Carbon|null $created_at
 */
#[Fillable(['gateway', 'gateway_event_id', 'type', 'payload'])]
class WebhookEvent extends Model
{
    protected $table = 'billing_webhook_events';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
